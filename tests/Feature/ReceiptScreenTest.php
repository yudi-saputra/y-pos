<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\OnboardingController;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\ReceiptSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $owner = User::factory()->owner()->create(['name' => 'Budi Owner']);
        $this->kasir = User::factory()->kasir()->create(['name' => 'Siti Kasir']);

        $category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Serum Vitamin C',
            'price' => 125000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ]);

        $this->transaction = Transaction::create([
            'uuid' => 'tx-receipt',
            'invoice_no' => 'INV-DEV123-20261228-0001',
            'device_id' => 'dev-123',
            'kasir_id' => $this->kasir->id,
            'subtotal' => 125000,
            'total' => 125000,
            'payment_method' => 'tunai',
            'paid_amount' => 150000,
            'change_amount' => 25000,
            'status' => 'lunas',
        ]);

        $this->transaction->items()->create([
            'uuid' => 'ti-receipt',
            'product_id' => $product->id,
            'product_name' => 'Serum Vitamin C',
            'price' => 125000,
            'cost_price' => 75000,
            'qty' => 1,
            'subtotal' => 125000,
        ]);
    }

    public function test_guest_is_redirected_from_receipt(): void
    {
        $this->withCookie(OnboardingController::COOKIE, '1')
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertRedirect(route('login'));
    }

    public function test_kasir_can_open_own_receipt(): void
    {
        $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertSee('INV-DEV123-20261228-0001')
            ->assertSee('Serum Vitamin C')
            ->assertSee('Siti Kasir')
            ->assertSee('TOTAL')
            ->assertSee('Kembalian')
            ->assertSee('Bagikan WhatsApp')
            ->assertSee('Cetak PDF');
    }

    public function test_kasir_cannot_open_other_cashier_receipt(): void
    {
        $otherKasir = User::factory()->kasir()->create();

        $this->actingAs($otherKasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertForbidden();
    }

    public function test_owner_can_open_any_receipt(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertSee('INV-DEV123-20261228-0001');
    }

    public function test_receipt_follows_saved_settings(): void
    {
        ReceiptSetting::current()->update([
            'header_text' => 'Toko Budi Skincare',
            'footer_text' => 'Terima kasih sudah berbelanja',
            'watermark_text' => 'Watermark Uji',
        ]);

        $owner = User::factory()->owner()->create();
        $business = BusinessSetting::create(['name' => 'Toko Budi', 'phone' => '08123']);
        $owner->update(['business_id' => $business->id]);

        $this->actingAs($owner)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertSee('Toko Budi')
            ->assertSee('Toko Budi Skincare')
            ->assertSee('Terima kasih sudah berbelanja')
            ->assertSee('Watermark Uji');
    }

    public function test_receipt_renders_local_fallback_when_transaction_not_on_server(): void
    {
        $this->actingAs($this->kasir)
            ->get('/receipts/INV-TIDAK-ADA-0001')
            ->assertOk()
            ->assertSee('Transaksi belum tersinkron ke server')
            ->assertSee('data-receipt-body', false);
    }

    public function test_receipt_hides_discount_row_when_no_discount(): void
    {
        $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertDontSee('Diskon');
    }

    public function test_receipt_shows_discount_when_present(): void
    {
        $this->transaction->update(['discount_value' => 12500, 'subtotal' => 137500, 'total' => 125000]);

        $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertSee('Diskon');
    }

    public function test_legacy_receipt_url_redirects(): void
    {
        $this->actingAs($this->kasir)
            ->get('/receipt/INV-DEV123-20261228-0001')
            ->assertRedirect('/receipts/INV-DEV123-20261228-0001');
    }

    public function test_receipt_prints_item_notes(): void
    {
        $this->transaction->items()->firstOrFail()->update(['notes' => 'Tanpa kemasan']);

        $html = $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertSee('Catatan: Tanpa kemasan')
            ->getContent();

        $this->assertStringContainsString('italic">Catatan: Tanpa kemasan', $html);
    }

    public function test_receipt_hides_note_when_item_has_none(): void
    {
        $html = $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->getContent();

        // Catatan transaksi tetap ada ("Catatan: -"), tapi catatan per item tidak dicetak.
        $this->assertStringNotContainsString('italic">Catatan: ', $html);
    }

    public function test_receipt_prints_sequential_number_when_enabled(): void
    {
        ReceiptSetting::current()->update(['sequential_numbering' => true]);

        $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertSee('No. Urut: 0001');
    }

    public function test_receipt_hides_sequential_number_when_disabled(): void
    {
        ReceiptSetting::current()->update(['sequential_numbering' => false]);

        $this->actingAs($this->kasir)
            ->get('/receipts/INV-DEV123-20261228-0001')
            ->assertOk()
            ->assertDontSee('No. Urut');
    }

    public function test_sequential_number_is_derived_from_invoice_counter(): void
    {
        $this->assertSame('0001', $this->transaction->sequentialNo());

        $this->transaction->update(['invoice_no' => 'INV-ABC123-20261228-0042']);
        $this->assertSame('0042', $this->transaction->fresh()->sequentialNo());

        $this->transaction->update(['invoice_no' => 'INV-TANPA-COUNTER']);
        $this->assertSame('-', $this->transaction->fresh()->sequentialNo());
    }
}
