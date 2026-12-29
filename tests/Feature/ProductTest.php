<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->category = Category::create(['name' => 'Skincare', 'icon' => 'heart']);
    }

    public function test_guest_cannot_access_products(): void
    {
        $this->get('/settings/products')->assertRedirect();
    }

    public function test_kasir_cannot_access_products(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings/products')
            ->assertForbidden();
    }

    public function test_owner_can_see_products_with_stats(): void
    {
        Product::create($this->payload(['name' => 'Serum Vitamin C', 'stock' => 10, 'min_stock' => 2]));
        Product::create($this->payload(['name' => 'Toner', 'stock' => 1, 'min_stock' => 2]));
        Product::create($this->payload(['name' => 'Masker', 'stock' => 0, 'min_stock' => 2]));

        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/products')
            ->assertOk()
            ->assertSee('Kelola Produk')
            ->assertSee('Serum Vitamin C')
            ->assertSee('Total Produk')
            ->assertSee('Stok Rendah')
            ->assertSee('Stok Habis');
    }

    public function test_product_form_has_quick_add_category_drawer(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/products')
            ->assertOk()
            ->assertSee('data-category-create-url', false)
            ->assertSee(route('categories.store'), false)
            ->assertSee('Tambah kategori baru')
            ->assertSee('data-category-quick-add', false)
            ->assertSee('data-category-quick-add-toggle', false)
            ->assertSee('data-category-quick-add-input', false)
            ->assertSee('data-category-quick-add-save', false)
            ->assertSee('data-category-quick-add-error', false)
            ->assertSee('Tambah Kategori');
    }

    public function test_owner_can_create_product(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', $this->postPayload())
            ->assertRedirect(route('products.index'));

        $product = Product::firstOrFail();
        $this->assertSame('Serum Vitamin C', $product->name);
        $this->assertNotNull($product->uuid);
        $this->assertSame('125000.00', $product->price);
        $this->assertSame('75000.00', $product->cost_price);
    }

    public function test_product_requires_name_category_and_price(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', ['name' => '', 'category_id' => '', 'price' => '', 'unit' => ''])
            ->assertSessionHasErrors(['name', 'category_id', 'price', 'unit']);
    }

    public function test_product_price_cannot_be_negative(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', $this->postPayload(['price' => -100]))
            ->assertSessionHasErrors('price');
    }

    public function test_owner_can_update_product(): void
    {
        $product = Product::create($this->payload());

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/products/{$product->id}", $this->postPayload([
                'name' => 'Serum Vitamin C 30ml',
                'price' => 150000,
            ]))
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame('Serum Vitamin C 30ml', $product->name);
        $this->assertSame('150000.00', $product->price);
    }

    public function test_owner_can_delete_product(): void
    {
        $product = Product::create($this->payload());

        $this->actingAs(User::factory()->owner()->create())
            ->delete("/settings/products/{$product->id}")
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_product_photo_is_stored_on_public_disk(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', $this->postPayload([
                'image' => UploadedFile::fake()->image('serum.jpg'),
            ]))
            ->assertRedirect(route('products.index'));

        $product = Product::firstOrFail();

        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_unlimited_stock_stores_zero_and_is_not_counted_as_empty(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', $this->postPayload([
                'manage_stock' => 0,
                'stock' => 99,
                'min_stock' => 5,
            ]))
            ->assertRedirect(route('products.index'));

        $product = Product::firstOrFail();
        $this->assertFalse($product->manage_stock);
        $this->assertSame(0, $product->stock);
        $this->assertSame('unlimited', $product->stockStatus());
        $this->assertSame(0, Product::outOfStock()->count());
        $this->assertSame(0, Product::lowStock()->count());
    }

    public function test_low_and_out_of_stock_scopes(): void
    {
        Product::create($this->payload(['name' => 'A', 'stock' => 1, 'min_stock' => 2]));
        Product::create($this->payload(['name' => 'B', 'stock' => 0, 'min_stock' => 2]));
        Product::create($this->payload(['name' => 'C', 'stock' => 10, 'min_stock' => 2]));

        $this->assertSame(['A'], Product::lowStock()->pluck('name')->all());
        $this->assertSame(['B'], Product::outOfStock()->pluck('name')->all());
    }

    public function test_products_can_be_filtered_by_search_and_category(): void
    {
        $other = Category::create(['name' => 'Fashion', 'icon' => 'bag']);
        Product::create($this->payload(['name' => 'Serum Vitamin C']));
        Product::create($this->payload(['name' => 'Kaos Polos', 'category_id' => $other->id]));

        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/settings/products?q=serum')
            ->assertOk()
            ->assertSee('Serum Vitamin C')
            ->assertDontSee('Kaos Polos');

        $this->actingAs($owner)
            ->get('/settings/products?category='.$other->id)
            ->assertOk()
            ->assertSee('Kaos Polos')
            ->assertDontSee('Serum Vitamin C');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'Serum Vitamin C',
            'price' => 125000,
            'cost_price' => 75000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 10,
            'min_stock' => 2,
            'is_priority' => false,
            'is_active' => true,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function postPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'Serum Vitamin C',
            'price' => 125000,
            'cost_price' => 75000,
            'unit' => 'pcs',
            'manage_stock' => 1,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => 1,
        ], $overrides);
    }
}
