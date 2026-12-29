<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Expense;
use App\Models\HeldCart;
use App\Models\Income;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\QrisSetting;
use App\Models\ReceiptSetting;
use App\Models\Receivable;
use App\Models\ReceivablePayment;
use App\Models\StockMovement;
use App\Models\SyncLog;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Hapus akun permanen harus membersihkan seluruh data bisnis (PRD US-12).
 */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * @return array{0: User, 1: User, 2: BusinessSetting}
     */
    private function seedBusiness(): array
    {
        Storage::fake('public');

        $business = BusinessSetting::create(['name' => 'Toko Budi', 'phone' => '0812']);
        $owner = User::factory()->owner()->create(['password' => 'secret1', 'business_id' => $business->id]);
        $kasir = User::factory()->kasir()->create(['business_id' => $business->id]);

        $category = Category::create(['name' => 'Skincare']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Serum',
            'price' => 100000,
            'cost_price' => 60000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 5,
            'min_stock' => 1,
            'image_path' => 'products/serum.jpg',
        ]);
        Storage::disk('public')->put('products/serum.jpg', 'x');

        $variant = ProductVariant::create(['product_id' => $product->id, 'name' => 'Ukuran']);
        ProductVariantOption::create(['variant_id' => $variant->id, 'label' => '30ml', 'stock' => 3]);

        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_RESTOCK,
            'qty' => 5,
            'stock_after' => 5,
            'created_by' => $owner->id,
        ]);

        $discount = Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20]);
        $customer = Customer::create(['name' => 'Siti', 'phone' => '08123456789', 'type' => 'reguler']);

        $this->seedTransactions($owner, $kasir, $product, $discount, $customer);

        Expense::create(['date' => now()->format('Y-m-d'), 'amount' => 50000, 'category' => 'Listrik', 'description' => '-', 'created_by' => $owner->id]);
        Income::create(['date' => now()->format('Y-m-d'), 'amount' => 100000, 'category' => 'Modal', 'description' => '-', 'created_by' => $owner->id]);
        HeldCart::create(['uuid' => 'hc-1', 'device_id' => 'dev-1', 'kasir_id' => $kasir->id, 'label' => 'Draft', 'items_json' => []]);
        SyncLog::create(['uuid' => 'op-1', 'device_id' => 'dev-1', 'user_id' => $owner->id, 'entity' => 'transaction', 'action' => 'create', 'status' => 'applied']);

        $receipt = ReceiptSetting::current();
        $receipt->update(['logo_path' => 'receipt/logo.png']);
        Storage::disk('public')->put('receipt/logo.png', 'x');

        $qris = QrisSetting::current();
        $qris->update(['image_path' => 'qris/merchant.png']);
        Storage::disk('public')->put('qris/merchant.png', 'x');

        return [$owner, $kasir, $business];
    }

    private function seedTransactions(User $owner, User $kasir, Product $product, Discount $discount, Customer $customer): void
    {
        $transaction = Transaction::create([
            'uuid' => 'trx-1',
            'invoice_no' => 'INV-1',
            'device_id' => 'dev-1',
            'kasir_id' => $kasir->id,
            'customer_id' => $customer->id,
            'discount_id' => $discount->id,
            'subtotal' => 100000,
            'total' => 80000,
            'payment_method' => 'kasbon',
            'paid_amount' => 0,
            'status' => 'kasbon',
        ]);

        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'product_name' => 'Serum',
            'price' => 100000,
            'cost_price' => 60000,
            'qty' => 1,
            'subtotal' => 100000,
        ]);

        $receivable = Receivable::create([
            'transaction_id' => $transaction->id,
            'customer_id' => $customer->id,
            'customer_name' => 'Siti',
            'total_amount' => 80000,
            'paid_amount' => 30000,
            'remaining' => 50000,
            'status' => Receivable::STATUS_BELUM_LUNAS,
        ]);

        ReceivablePayment::create([
            'receivable_id' => $receivable->id,
            'amount' => 30000,
            'paid_at' => now()->format('Y-m-d'),
            'method' => 'tunai',
        ]);
    }

    public function test_delete_account_wipes_all_business_data(): void
    {
        [$owner] = $this->seedBusiness();

        $this->actingAs($owner)
            ->delete('/settings/account', ['password' => 'secret1', 'confirm_text' => 'HAPUS'])
            ->assertRedirect(route('login'));

        $this->assertGuest();

        foreach ([
            'users', 'business_settings', 'categories', 'products', 'product_variants',
            'product_variant_options', 'discounts', 'customers', 'stock_movements',
            'transactions', 'transaction_items', 'receivables', 'receivable_payments',
            'expenses', 'incomes', 'held_carts', 'sync_log', 'receipt_settings', 'qris_settings',
        ] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        Storage::disk('public')->assertMissing('products/serum.jpg');
        Storage::disk('public')->assertMissing('receipt/logo.png');
        Storage::disk('public')->assertMissing('qris/merchant.png');
    }

    public function test_delete_account_removes_soft_deleted_rows_and_tokens(): void
    {
        [$owner, $kasir] = $this->seedBusiness();

        $kasir->tokens()->create([
            'name' => 'device',
            'token' => hash('sha256', 'plain-token'),
            'abilities' => ['*'],
        ]);

        // Baris yang sudah di-soft-delete tetap harus ikut terhapus.
        $kasir->delete();
        Expense::firstOrFail()->delete();

        $this->actingAs($owner)
            ->delete('/settings/account', ['password' => 'secret1', 'confirm_text' => 'HAPUS'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_delete_account_keeps_master_data_when_other_business_exists(): void
    {
        [$owner] = $this->seedBusiness();

        $otherBusiness = BusinessSetting::create(['name' => 'Toko Lain']);
        User::factory()->owner()->create(['business_id' => $otherBusiness->id]);

        $this->actingAs($owner)
            ->delete('/settings/account', ['password' => 'secret1', 'confirm_text' => 'HAPUS'])
            ->assertRedirect(route('login'));

        // Data milik bisnis yang dihapus ikut hilang.
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertDatabaseCount('receivables', 0);
        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseCount('incomes', 0);
        $this->assertDatabaseCount('held_carts', 0);

        // Master data bersama & bisnis lain tetap utuh.
        $this->assertDatabaseHas('business_settings', ['id' => $otherBusiness->id]);
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('discounts', 1);
        $this->assertDatabaseCount('users', 1);
    }
}
