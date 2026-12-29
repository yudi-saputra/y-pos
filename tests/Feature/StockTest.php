<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Serum Vitamin C',
            'price' => 125000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ]);
        $this->owner = User::factory()->owner()->create();
    }

    public function test_kasir_cannot_adjust_stock(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get("/settings/products/{$this->product->id}/stock")
            ->assertForbidden();
    }

    public function test_owner_can_view_stock_history(): void
    {
        $this->actingAs($this->owner)
            ->get("/settings/products/{$this->product->id}/stock")
            ->assertOk()
            ->assertSee('Riwayat Stok')
            ->assertSee('Serum Vitamin C')
            ->assertSee('Belum ada mutasi stok');
    }

    public function test_adjusting_stock_down_records_negative_movement(): void
    {
        $this->actingAs($this->owner)
            ->put("/settings/products/{$this->product->id}/stock", [
                'stock' => 6,
                'note' => 'Stok opname',
            ])
            ->assertRedirect(route('products.stock.index', $this->product));

        $movement = StockMovement::firstOrFail();

        $this->assertSame($this->product->id, $movement->product_id);
        $this->assertSame('adjustment', $movement->type);
        $this->assertSame(-4, $movement->qty);
        $this->assertSame(6, $movement->stock_after);
        $this->assertSame('Stok opname', $movement->note);
        $this->assertSame($this->owner->id, $movement->created_by);
        $this->assertNotNull($movement->uuid);
        $this->assertSame(6, $this->product->fresh()->stock);
    }

    public function test_adjusting_stock_up_records_restock_movement(): void
    {
        $this->actingAs($this->owner)
            ->put("/settings/products/{$this->product->id}/stock", ['stock' => 25])
            ->assertRedirect(route('products.stock.index', $this->product));

        $movement = StockMovement::firstOrFail();

        $this->assertSame('restock', $movement->type);
        $this->assertSame(15, $movement->qty);
        $this->assertSame(25, $movement->stock_after);
        $this->assertSame(25, $this->product->fresh()->stock);
    }

    public function test_adjusting_to_same_stock_writes_no_movement(): void
    {
        $this->actingAs($this->owner)
            ->put("/settings/products/{$this->product->id}/stock", ['stock' => 10])
            ->assertRedirect(route('products.stock.adjust', $this->product))
            ->assertSessionHas('status', 'Stok tidak berubah.');

        $this->assertSame(0, StockMovement::count());
    }

    public function test_stock_cannot_be_negative(): void
    {
        $this->actingAs($this->owner)
            ->put("/settings/products/{$this->product->id}/stock", ['stock' => -3])
            ->assertSessionHasErrors('stock');

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_restock_adds_qty_and_records_movement(): void
    {
        $this->actingAs($this->owner)
            ->post("/settings/products/{$this->product->id}/stock/restock", ['qty' => 5])
            ->assertRedirect(route('products.stock.index', $this->product));

        $movement = StockMovement::firstOrFail();

        $this->assertSame('restock', $movement->type);
        $this->assertSame(5, $movement->qty);
        $this->assertSame(15, $movement->stock_after);
        $this->assertSame(15, $this->product->fresh()->stock);
    }

    public function test_restock_requires_positive_qty(): void
    {
        $this->actingAs($this->owner)
            ->post("/settings/products/{$this->product->id}/stock/restock", ['qty' => 0])
            ->assertSessionHasErrors('qty');

        $this->assertSame(0, StockMovement::count());
    }

    public function test_creating_product_with_initial_stock_records_movement(): void
    {
        $category = Category::firstOrFail();

        $this->actingAs($this->owner)
            ->post('/settings/products', [
                'name' => 'Toner',
                'category_id' => $category->id,
                'price' => 50000,
                'unit' => 'pcs',
                'manage_stock' => 1,
                'stock' => 7,
                'min_stock' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Toner')->firstOrFail();
        $movement = StockMovement::firstOrFail();

        $this->assertSame(7, $product->stock);
        $this->assertSame($product->id, $movement->product_id);
        $this->assertSame(7, $movement->qty);
        $this->assertSame('restock', $movement->type);
        $this->assertSame('Stok awal produk', $movement->note);
    }

    public function test_updating_product_does_not_change_stock(): void
    {
        $category = Category::firstOrFail();

        $this->actingAs($this->owner)
            ->put("/settings/products/{$this->product->id}", [
                'name' => 'Serum Baru',
                'category_id' => $category->id,
                'price' => 150000,
                'unit' => 'pcs',
                'manage_stock' => 1,
                'stock' => 999,
                'min_stock' => 2,
                'is_active' => 1,
            ])
            ->assertRedirect(route('products.index'));

        $this->assertSame('Serum Baru', $this->product->fresh()->name);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_history_lists_movements_newest_first(): void
    {
        $this->actingAs($this->owner)->put("/settings/products/{$this->product->id}/stock", ['stock' => 15, 'note' => 'Restok pertama']);
        $this->actingAs($this->owner)->put("/settings/products/{$this->product->id}/stock", ['stock' => 12, 'note' => 'Barang rusak']);

        $this->actingAs($this->owner)
            ->get("/settings/products/{$this->product->id}/stock")
            ->assertOk()
            ->assertSeeInOrder(['Barang rusak', 'Restok pertama'])
            ->assertSee('+5')
            ->assertSee('-3');
    }

    public function test_owner_can_open_adjust_form(): void
    {
        $this->actingAs($this->owner)
            ->get("/settings/products/{$this->product->id}/stock/adjust")
            ->assertOk()
            ->assertSee('Sesuaikan Stok')
            ->assertSee('Serum Vitamin C');
    }

    public function test_history_is_paginated_twenty_per_page(): void
    {
        // 25 mutasi → halaman 1 = 20 baris, halaman 2 = 5 baris.
        for ($i = 1; $i <= 25; $i++) {
            StockMovement::create([
                'product_id' => $this->product->id,
                'type' => StockMovement::TYPE_RESTOCK,
                'qty' => 1,
                'stock_after' => 10 + $i,
                'note' => sprintf('Mutasi ke-%02d', $i),
            ]);
        }

        $this->actingAs($this->owner)
            ->get("/settings/products/{$this->product->id}/stock")
            ->assertOk()
            ->assertSee('1–20 dari 25')
            ->assertSee('Mutasi ke-25')
            ->assertDontSee('Mutasi ke-01')
            ->assertSee('Berikutnya');

        $this->actingAs($this->owner)
            ->get("/settings/products/{$this->product->id}/stock?page=2")
            ->assertOk()
            ->assertSee('21–25 dari 25')
            ->assertSee('Mutasi ke-05')
            ->assertDontSee('Mutasi ke-25')
            ->assertSee('Sebelumnya');
    }

    public function test_history_without_movements_shows_no_pagination(): void
    {
        $this->actingAs($this->owner)
            ->get("/settings/products/{$this->product->id}/stock")
            ->assertOk()
            ->assertDontSee('Berikutnya')
            ->assertDontSee('Sebelumnya');
    }
}
