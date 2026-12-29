<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFormRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
        $this->product = Product::create([
            'category_id' => $category->id, 'name' => 'Serum', 'price' => 1000, 'unit' => 'pcs',
            'manage_stock' => true, 'stock' => 5, 'min_stock' => 1, 'is_active' => true,
            'image_path' => 'products/lama.jpg',
        ]);
        $this->actingAs(User::factory()->owner()->create());
    }

    /** Payload persis seperti yang dikirim browser: checkbox mati tidak ikut terkirim. */
    private function browserPayload(array $overrides = []): array
    {
        return array_merge([
            'product_id' => $this->product->id, 'name' => 'Serum', 'price' => 1000, 'unit' => 'pcs',
            'category_id' => $this->product->category_id, 'manage_stock' => '1', 'stock' => 5, 'min_stock' => 1,
        ], $overrides);
    }

    public function test_editing_without_new_photo_keeps_the_photo(): void
    {
        $this->put("/settings/products/{$this->product->id}", $this->browserPayload(['is_active' => '1']));

        $this->assertSame('products/lama.jpg', $this->product->fresh()->image_path);
    }

    public function test_switching_product_off_is_saved(): void
    {
        $this->put("/settings/products/{$this->product->id}", $this->browserPayload(['is_active' => '0']));

        $this->assertFalse($this->product->fresh()->is_active);
    }

    public function test_form_sends_zero_when_toggles_are_off(): void
    {
        $this->get('/settings/products')
            ->assertSee('<input type="hidden" name="is_active" value="0">', false)
            ->assertSee('<input type="hidden" name="is_priority" value="0">', false);
    }

    public function test_stock_filter_lists_only_matching_products(): void
    {
        Product::create([...$this->product->only(['category_id', 'price', 'unit', 'manage_stock', 'min_stock']), 'name' => 'Toner Kosong', 'stock' => 0]);

        $this->get('/settings/products?stock=empty')->assertSee('Toner Kosong')->assertDontSee('Edit Serum');
    }

    public function test_failed_edit_reopens_as_edit_not_create(): void
    {
        $html = $this->from('/settings/products')
            ->followingRedirects()
            ->put("/settings/products/{$this->product->id}", $this->browserPayload(['name' => '']))
            ->getContent();

        $this->assertMatchesRegularExpression(
            '#<form[^>]+action="'.preg_quote(route('products.update', $this->product), '#').'"[^>]+data-product-modal-form#',
            $html,
        );
    }
}
