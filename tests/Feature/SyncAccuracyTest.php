<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\SyncLog;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Akurasi uang, waktu, dan pengiriman ulang pada `/sync/push`. */
class SyncAccuracyTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-28 12:00:00', 'Asia/Jakarta'));

        $category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        $this->product = Product::create([
            'category_id' => $category->id, 'name' => 'Serum', 'price' => 100000, 'cost_price' => 60000,
            'manage_stock' => true, 'stock' => 10, 'is_active' => true,
        ]);

        Sanctum::actingAs(User::factory()->kasir()->create());
    }

    public function test_item_discount_is_deducted_only_once(): void
    {
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);

        // Payload seperti pos-transaction.js: diskon item 10rb + diskon checkout 5rb.
        $this->push(
            ['discount_value' => 15000, 'status' => 'kasbon', 'payment_method' => 'kasbon', 'customer_uuid' => $customer->uuid],
            ['discount_amount' => 10000, 'subtotal' => 90000],
        )->assertJsonPath('data.results.0.status', 'applied');

        $transaction = Transaction::firstOrFail();
        $this->assertSame('100000.00', $transaction->subtotal);
        $this->assertSame('85000.00', $transaction->total);
        $this->assertSame('85000.00', Receivable::firstOrFail()->total_amount);

        $summary = app(ReportService::class)->summary(today(), today());
        $this->assertSame(85000.0, (float) $summary['sales']);
        $this->assertSame(25000.0, (float) $summary['gross_profit']);
    }

    public function test_discount_labels_are_stored_and_printed_on_the_receipt(): void
    {
        $this->push(
            ['discount_value' => 39000, 'discount_label' => 'Member 10%', 'paid_amount' => 100000, 'invoice_no' => 'INV-LABEL-1'],
            ['discount_amount' => 30000, 'discount_label' => 'Reseller 30%', 'subtotal' => 70000],
        )->assertJsonPath('data.results.0.status', 'applied');

        $this->assertSame('Member 10%', Transaction::firstOrFail()->discount_label);
        $this->assertSame('Reseller 30%', Transaction::firstOrFail()->items()->first()->discount_label);

        $this->actingAs(User::factory()->owner()->create(), 'web')
            ->get('/receipts/INV-LABEL-1')
            ->assertOk()
            ->assertSeeInOrder(['Reseller 30%', '-30.000', 'Diskon item', '-30.000', 'Member 10%', '-9.000']);
    }

    public function test_offline_transaction_keeps_the_time_of_sale_in_local_timezone(): void
    {
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);

        // 26 Des 18:30 UTC = 27 Des 01:30 WIB.
        $this->push([
            'created_at' => '2026-12-26T18:30:00.000Z', 'status' => 'kasbon',
            'payment_method' => 'kasbon', 'customer_uuid' => $customer->uuid,
        ]);

        $transaction = Transaction::firstOrFail();
        $this->assertSame('2026-12-27 01:30:00', $transaction->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-27 01:30:00', $transaction->items()->first()->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-27', Receivable::firstOrFail()->created_at->format('Y-m-d'));
        // `updated_at` tetap waktu sync supaya ikut terambil delta pull.
        $this->assertSame('2026-12-28', $transaction->updated_at->format('Y-m-d'));
    }

    public function test_missing_invalid_or_future_time_falls_back_to_server_time(): void
    {
        foreach ([null, 'bukan-tanggal', '2027-06-01T00:00:00Z'] as $i => $createdAt) {
            $this->push(['created_at' => $createdAt], [], "op-$i", "tx-$i")
                ->assertJsonPath('data.results.0.status', 'applied');

            $this->assertSame('2026-12-28 12:00:00', Transaction::where('uuid', "tx-$i")->firstOrFail()->created_at->format('Y-m-d H:i:s'));
        }
    }

    public function test_failed_operation_is_processed_again_when_retried(): void
    {
        $this->push([], ['product_uuid' => 'belum-ada'])->assertJsonPath('data.results.0.status', 'failed');
        $this->assertSame(0, Transaction::count());

        $this->push()->assertJsonPath('data.results.0.status', 'applied');

        $this->assertSame(1, Transaction::count());
        $this->assertSame(1, SyncLog::count());
        $this->assertSame('applied', SyncLog::firstOrFail()->status);
        $this->assertNull(SyncLog::firstOrFail()->error);
        $this->assertSame(9, $this->product->fresh()->stock);
    }

    public function test_cost_comes_from_the_server_and_a_wrong_price_is_flagged(): void
    {
        $this->push(['paid_amount' => 1], ['price' => 1, 'subtotal' => 999999, 'cost_price' => 0])
            ->assertJsonPath('data.results.0.status', 'applied');

        $transaction = Transaction::firstOrFail();
        $this->assertSame('1.00', $transaction->total);
        $this->assertSame('60000.00', $transaction->items()->first()->cost_price);
        $this->assertStringContainsString('Harga Serum Rp1, harga saat ini Rp100.000', $transaction->review_note);
    }

    public function test_normal_sale_is_not_flagged(): void
    {
        Discount::create(['name' => 'Promo', 'type' => 'percent', 'value' => 10]);

        $this->push(['discount_value' => 19000, 'paid_amount' => 81000], ['discount_amount' => 10000]);

        $this->assertNull(Transaction::firstOrFail()->review_note);
    }

    public function test_unregistered_discount_and_short_payment_are_flagged(): void
    {
        $this->push(['discount_value' => 100000 - 500, 'paid_amount' => 100]);

        $note = Transaction::firstOrFail()->review_note;
        $this->assertStringContainsString('Diskon transaksi melebihi', $note);
        $this->assertStringContainsString('kurang dari total', $note);
    }

    public function test_impossible_numbers_are_rejected(): void
    {
        $cases = [
            [[], ['qty' => -1]],
            [[], ['price' => -5]],
            [[], ['discount_amount' => 200000]],
            [['discount_value' => -5000], []],
        ];

        foreach ($cases as $i => [$payload, $item]) {
            $this->push($payload, $item, "op-$i", "tx-$i")->assertJsonPath('data.results.0.status', 'failed');
        }

        $this->assertSame(0, Transaction::count());
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_variant_option_price_and_cost_are_used(): void
    {
        $variant = $this->product->variants()->create(['name' => 'Ukuran', 'price_mode' => 'replace']);
        $option = $variant->options()->create(['label' => 'L', 'price' => 150000, 'cost_price' => 90000, 'stock' => 5]);

        $this->push([], ['price' => 150000, 'variant_option_uuids' => [$option->uuid]]);

        $this->assertNull(Transaction::firstOrFail()->review_note);
        $this->assertSame('90000.00', Transaction::firstOrFail()->items()->first()->cost_price);
    }

    public function test_unlimited_variant_product_is_sellable_and_keeps_no_stock(): void
    {
        $this->product->update(['manage_stock' => false, 'stock' => 0]);
        $variant = $this->product->variants()->create(['name' => 'Ukuran', 'price_mode' => 'add']);
        $option = $variant->options()->create(['label' => 'M', 'price' => 0, 'stock' => 0]);

        $this->assertSame('unlimited', $this->product->fresh()->load('variants.options')->stockStatus());

        $this->push([], ['variant_option_uuids' => [$option->uuid]]);

        $this->assertSame(0, $option->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cost_is_only_sent_to_the_owner(): void
    {
        $this->push();

        $pull = $this->getJson('/api/v1/sync/pull')->assertOk();
        $this->assertNull($pull->json('data.products.0.cost_price'));
        $this->assertNull($pull->json('data.transactions.0.items.0.cost_price'));
        $this->actingAs(auth()->user(), 'web')->get('/')->assertOk()->assertDontSee('data-product-cost="60000"', false);

        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->assertEquals(60000, $this->getJson('/api/v1/sync/pull')->json('data.products.0.cost_price'));
        $this->actingAs($owner, 'web')->get('/')->assertSee('data-product-cost="60000"', false);
    }

    public function test_deleting_the_account_tells_the_device_to_wipe_its_data(): void
    {
        $owner = User::factory()->owner()->create(['password' => 'rahasia-123']);

        $this->actingAs($owner, 'web')
            ->delete('/settings/account', ['password' => 'rahasia-123', 'confirm_text' => 'HAPUS'])
            ->assertSessionHas('wipe_device');

        $this->get('/login')->assertSee('data-wipe-device', false);
    }

    public function test_deactivated_cashier_loses_access_immediately(): void
    {
        $kasir = User::factory()->kasir()->create(['is_active' => false]);
        Sanctum::actingAs($kasir);

        $this->postJson('/api/v1/sync/push', ['operations' => []])->assertForbidden();
        $this->getJson('/api/v1/sync/pull')->assertForbidden();

        $this->actingAs($kasir, 'web')->get('/')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $item
     */
    private function push(array $payload = [], array $item = [], string $op = 'op-1', string $tx = 'tx-1')
    {
        return $this->postJson('/api/v1/sync/push', [
            'device_id' => 'dev-1',
            'operations' => [[
                'uuid' => $op, 'entity' => 'transaction', 'entity_uuid' => $tx, 'action' => 'create',
                'payload' => array_merge([
                    'invoice_no' => "INV-$tx", 'payment_method' => 'tunai', 'status' => 'lunas',
                    'items' => [array_merge([
                        'product_uuid' => $this->product->uuid, 'product_name' => 'Serum',
                        'price' => 100000, 'cost_price' => 60000, 'qty' => 1, 'subtotal' => 100000,
                    ], $item)],
                ], $payload),
            ]],
        ])->assertOk();
    }
}
