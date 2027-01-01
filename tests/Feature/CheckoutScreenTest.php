<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\OnboardingController;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\QrisSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_cannot_open_checkout(): void
    {
        $this->withCookie(OnboardingController::COOKIE, '1')
            ->get('/checkout')
            ->assertRedirect(route('login'));
    }

    public function test_kasir_can_open_checkout_empty_state(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Keranjang Kosong')
            ->assertSee('Ke Menu Kasir')
            ->assertSee('data-cart-items', false);
    }

    public function test_bottom_nav_links_to_checkout(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->assertSee(route('checkout.index'), false);
    }

    public function test_pos_embeds_variant_data_for_products_with_variants(): void
    {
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
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Ukuran',
            'is_required' => true,
            'allow_multiple' => false,
            'price_mode' => 'replace',
        ]);
        ProductVariantOption::create([
            'variant_id' => $variant->id,
            'label' => '30ml',
            'price' => 125000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $html = $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-variants-json', $html);
        $this->assertStringContainsString('30ml', $html);
        $this->assertStringContainsString('data-variant-picker', $html);
    }

    public function test_checkout_shows_only_active_discounts(): void
    {
        Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20, 'is_active' => true]);
        Discount::create(['name' => 'Promo Lama', 'type' => 'nominal', 'value' => 5000, 'is_active' => false]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Reseller')
            ->assertSee('20%')
            ->assertDontSee('Promo Lama');
    }

    public function test_checkout_shows_all_payment_methods(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Tunai')
            ->assertSee('QRIS')
            ->assertSee('Transfer')
            ->assertSee('Kasbon')
            ->assertSee('Lainnya');
    }

    public function test_checkout_hides_qris_panel_when_qris_not_configured(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertDontSee('data-checkout-qris', false)
            ->assertDontSee('Scan QRIS untuk membayar');
    }

    public function test_checkout_hides_qris_panel_when_qris_has_no_image(): void
    {
        QrisSetting::current()->update(['merchant_name' => 'Toko Budi', 'is_active' => true]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertDontSee('data-checkout-qris', false);
    }

    public function test_checkout_shows_qris_panel_when_active_with_image(): void
    {
        QrisSetting::current()->update([
            'merchant_name' => 'Toko Budi',
            'image_path' => 'qris/merchant.png',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('data-checkout-qris', false)
            ->assertSee('data-checkout-qris-total', false)
            ->assertSee('Scan QRIS untuk membayar')
            ->assertSee('Toko Budi')
            ->assertSee('qris/merchant.png', false);
    }

    public function test_checkout_hides_qris_panel_when_inactive(): void
    {
        QrisSetting::current()->update([
            'merchant_name' => 'Toko Budi',
            'image_path' => 'qris/merchant.png',
            'is_active' => false,
        ]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertDontSee('data-checkout-qris', false);
    }

    public function test_checkout_has_cash_and_change_fields(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Uang Bayar')
            ->assertSee('Kembalian')
            ->assertSee('data-checkout-paid', false)
            ->assertSee('data-checkout-change', false)
            ->assertSee('data-checkout-discount', false);
    }

    public function test_checkout_has_save_transaction_button_and_customer_select(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Proses Pembayaran')
            ->assertSee('Simpan Transaksi')
            ->assertSee('data-checkout-save', false)
            ->assertSee('data-checkout-pay-open', false)
            ->assertSee('data-checkout-customer', false)
            ->assertSee('Pelanggan');
    }

    public function test_checkout_header_has_hold_and_clear_actions(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Hapus Semua')
            ->assertSee('Tambah Produk')
            ->assertSee('data-checkout-clear', false)
            ->assertSee('data-hold-open', false)
            ->assertDontSee('data-header-subtitle', false);
    }

    public function test_checkout_header_hides_sync_badge_and_profile(): void
    {
        $kasir = User::factory()->kasir()->create(['name' => 'Siti Kasir']);

        $this->actingAs($kasir)
            ->get('/checkout')
            ->assertOk()
            ->assertDontSee('data-sync-status', false)
            ->assertDontSee('data-sync-button', false)
            ->assertDontSee('data-account-menu', false)
            ->assertSee('data-hold-open', false)
            ->assertSee('data-checkout-clear', false);
    }

    public function test_pos_header_keeps_sync_status_and_profile(): void
    {
        $kasir = User::factory()->kasir()->create(['name' => 'Siti Kasir']);

        $this->actingAs($kasir)
            ->get('/')
            ->assertOk()
            ->assertSee('data-sync-status', false)
            ->assertDontSee('data-sync-button', false)
            ->assertSee('data-account-menu', false);
    }

    public function test_checkout_clear_button_is_hidden_until_cart_has_items(): void
    {
        $html = $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->getContent();

        // Markup "Hapus Semua" ada tapi disembunyikan; JS menampilkannya saat keranjang berisi.
        $this->assertMatchesRegularExpression('/class="hidden[^"]*"[^>]*data-checkout-clear/', $html);
    }

    public function test_checkout_summary_sits_inside_bottom_action_bar(): void
    {
        $html = $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->getContent();

        // Subtotal/Total harus berada di dalam bar aksi (data-checkout-bar), bukan di daftar item.
        $barStart = strpos($html, 'data-checkout-bar');
        $subtotalPos = strpos($html, 'data-cart-subtotal');
        $itemsEnd = strpos($html, '</ul>');

        $this->assertNotFalse($barStart);
        $this->assertNotFalse($subtotalPos);
        $this->assertNotFalse($itemsEnd);
        $this->assertGreaterThan($barStart, $subtotalPos);
        $this->assertGreaterThan($itemsEnd, $barStart);
    }

    public function test_checkout_item_row_has_qty_input_and_discount_button(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('data-item-qty-input', false)
            ->assertSee('data-item-discount-open', false)
            ->assertSee('Tambahkan Diskon')
            ->assertSee('data-item-reset', false)
            ->assertSee('Reset Semua')
            ->assertSee('Tambah Catatan')
            ->assertSee('data-item-discount-sheet', false)
            ->assertSee('Diskon Item');
    }

    public function test_checkout_item_row_has_no_delete_icon_beside_subtotal(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertDontSee('data-item-remove', false)
            ->assertDontSee('Hapus item')
            // Item tetap bisa dihapus lewat qty: tombol − sampai 0 atau ketik 0 di input jumlah.
            ->assertSee('data-item-dec', false)
            ->assertSee('data-item-qty-input', false);
    }

    public function test_checkout_has_item_discount_rows_above_subtotal_and_in_summary(): void
    {
        $html = $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->getContent();

        // Baris "Diskon item:" per kartu produk (di atas Subtotal) dan di ringkasan bawah (di bawah Subtotal).
        $this->assertStringContainsString('data-item-discount-row', $html);
        $this->assertStringContainsString('data-checkout-item-discount-row', $html);
        $this->assertSame(2, substr_count($html, 'Diskon item:'));

        // Di ringkasan bawah: urutan Subtotal → Diskon item → Total.
        $subtotalPos = strpos($html, 'data-cart-subtotal');
        $itemDiscountPos = strpos($html, 'data-checkout-item-discount-row');
        $totalPos = strpos($html, 'data-cart-total');

        $this->assertGreaterThan($subtotalPos, $itemDiscountPos);
        $this->assertGreaterThan($itemDiscountPos, $totalPos);

        // Baris ringkasan harus memakai kelas `hidden` (bukan atribut HTML `hidden`)
        // supaya JS bisa menampilkannya saat ada diskon.
        $this->assertMatchesRegularExpression('/class="hidden items-center justify-between text-sm"\s+data-checkout-item-discount-row/', $html);
        $this->assertMatchesRegularExpression('/class="hidden items-center justify-between text-sm"\s+data-checkout-discount-row/', $html);
    }

    public function test_checkout_has_confirm_modal_for_removing_last_item(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('data-confirm-modal', false)
            ->assertSee('data-confirm-title', false)
            ->assertSee('data-confirm-message', false)
            ->assertSee('data-confirm-ok', false)
            ->assertSee('data-confirm-cancel', false)
            ->assertSee('Batal')
            ->assertSee('Hapus');
    }

    public function test_hold_button_has_draft_count_badge(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('data-hold-count', false)
            ->assertSee('data-hold-open', false);
    }

    public function test_checkout_has_hold_draft_sheet(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('data-hold-sheet', false)
            ->assertSee('Tahan Keranjang')
            ->assertSee('data-hold-save', false)
            ->assertSee('data-hold-list', false)
            ->assertSee('Belum ada draft tersimpan')
            ->assertSee('data-hold-label', false);
    }

    public function test_checkout_menu_sheet_lists_hold_print_download(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Tahan')
            ->assertSee('Simpan keranjang sebagai draft/open bill')
            ->assertSee('Cetak Pesanan')
            ->assertSee('Download Pesanan')
            ->assertSee('data-checkout-menu', false);
    }

    public function test_checkout_lists_only_active_customers(): void
    {
        Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler', 'is_active' => true]);
        Customer::create(['name' => 'Siti Nonaktif', 'phone' => '0813', 'type' => 'reguler', 'is_active' => false]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('0812')
            ->assertDontSee('Siti Nonaktif');
    }

    public function test_checkout_has_item_note_sheet_and_markup(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('data-item-note-sheet', false)
            ->assertSee('data-item-note-input', false)
            ->assertSee('data-item-note-save', false)
            ->assertSee('data-item-note-label', false)
            ->assertSee('data-item-note-remove', false)
            ->assertSee('Hapus Catatan')
            ->assertSee('Catatan Item');
    }

    public function test_pos_variant_picker_not_rendered_without_variants(): void
    {
        $category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Masker',
            'price' => 15000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 5,
            'min_stock' => 1,
            'is_active' => true,
        ]);

        $html = $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-variants-json', $html);
        $this->assertStringNotContainsString('"uuid"', $html);
    }
}
