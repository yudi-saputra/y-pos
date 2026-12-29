<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosScreenTest extends TestCase
{
    use RefreshDatabase;

    private Category $skincare;

    private Category $fashion;

    private Category $hidden;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->skincare = Category::create(['name' => 'Skincare', 'icon' => 'heart', 'is_visible' => true]);
        $this->fashion = Category::create(['name' => 'Fashion', 'icon' => 'bag', 'is_visible' => true]);
        $this->hidden = Category::create(['name' => 'Tersembunyi', 'icon' => 'tag', 'is_visible' => false]);

        Product::create([
            'category_id' => $this->skincare->id,
            'name' => 'Serum Vitamin C',
            'price' => 125000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $this->skincare->id,
            'name' => 'Masker Sheet',
            'price' => 15000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 0,
            'min_stock' => 2,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $this->fashion->id,
            'name' => 'Kaos Polos',
            'price' => 75000,
            'unit' => 'pcs',
            'manage_stock' => false,
            'stock' => 0,
            'min_stock' => 0,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $this->fashion->id,
            'name' => 'Produk Nonaktif',
            'price' => 50000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 5,
            'min_stock' => 1,
            'is_active' => false,
        ]);
        Product::create([
            'category_id' => $this->hidden->id,
            'name' => 'Produk Kategori Tersembunyi',
            'price' => 99000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 5,
            'min_stock' => 1,
            'is_active' => true,
        ]);
    }

    public function test_kasir_can_open_pos_screen(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Serum Vitamin C')
            ->assertSee('Cari produk...');
    }

    public function test_pos_shows_only_active_products(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Serum Vitamin C')
            ->assertDontSee('Produk Nonaktif');
    }

    public function test_pos_shows_only_visible_category_chips_with_counts(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Skincare (2)')
            ->assertSee('Fashion (1)')
            ->assertDontSee('Tersembunyi');
    }

    public function test_pos_hides_products_from_hidden_category(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertDontSee('Produk Kategori Tersembunyi')
            // "Semua (n)" hanya menghitung produk yang tampil.
            ->assertSee('Semua (3)');
    }

    public function test_hidden_category_product_reappears_when_category_is_visible_again(): void
    {
        $this->hidden->update(['is_visible' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Produk Kategori Tersembunyi')
            ->assertSee('Tersembunyi (1)')
            ->assertSee('Semua (4)');
    }

    public function test_pos_marks_out_of_stock_product_as_disabled(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Stok habis')
            ->assertSee('data-product-status="empty"', false)
            ->assertSee('disabled', false);
    }

    public function test_pos_shows_price_and_unlimited_stock(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Rp125.000')
            ->assertSee('Rp75.000')
            ->assertSee('Stok: ∞');
    }

    public function test_pos_has_cart_count_badge_and_floating_cart_bar(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('data-pos-qty', false)
            ->assertSee('data-pos-cart-bar', false)
            ->assertSee('data-pos-cart-count', false)
            ->assertSee('data-pos-cart-items', false)
            ->assertSee('data-pos-cart-total', false)
            ->assertSee('0 item');
    }

    public function test_pos_exposes_manage_stock_flag_for_cart_limits(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->getContent();

        // Produk dengan manajemen stok → flag aktif; produk tak terbatas → 0.
        $this->assertStringContainsString('data-product-name="Serum Vitamin C"', $html);
        $this->assertStringContainsString('data-product-manage-stock="1"', $html);
        $this->assertStringContainsString('data-product-manage-stock="0"', $html);
    }
}
