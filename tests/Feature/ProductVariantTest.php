<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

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
    }

    public function test_kasir_cannot_create_variant(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload())
            ->assertForbidden();
    }

    public function test_owner_can_create_variant_with_options(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload())
            ->assertRedirect(route('products.index'));

        $variant = ProductVariant::firstOrFail();

        $this->assertSame('Ukuran', $variant->name);
        $this->assertNotNull($variant->uuid);
        $this->assertTrue($variant->is_required);
        $this->assertFalse($variant->allow_multiple);
        $this->assertSame('replace', $variant->price_mode);
        $this->assertSame(2, $variant->options()->count());
        $this->assertSame(
            ['37', '38'],
            $variant->options()->orderBy('id')->pluck('label')->all()
        );
    }

    public function test_variant_option_stores_expired_date(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload([
                'options' => [[
                    'label' => '100ml',
                    'price' => 175000,
                    'cost_price' => 90000,
                    'stock' => 4,
                    'expired_at' => '2027-06-30',
                ]],
            ]))
            ->assertRedirect(route('products.index'));

        $option = ProductVariant::firstOrFail()->options()->firstOrFail();

        $this->assertSame('2027-06-30', $option->expired_at->format('Y-m-d'));
        $this->assertSame('90000.00', $option->cost_price);
    }

    public function test_variant_requires_name_and_at_least_one_option(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", [
                'name' => '',
                'price_mode' => 'replace',
                'options' => [],
            ])
            ->assertSessionHasErrors(['name', 'options'], null, 'variant');
    }

    public function test_variant_option_requires_label_price_and_stock(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", [
                'name' => 'Ukuran',
                'price_mode' => 'add',
                'options' => [['label' => '', 'price' => '', 'stock' => '']],
            ])
            ->assertSessionHasErrors([
                'options.0.label',
                'options.0.price',
                'options.0.stock',
            ], null, 'variant');
    }

    public function test_variant_price_mode_must_be_add_or_replace(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload(['price_mode' => 'bogus']))
            ->assertSessionHasErrors('price_mode', null, 'variant');
    }

    public function test_owner_can_update_variant_replaces_options(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload());

        $variant = ProductVariant::firstOrFail();

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/variants/{$variant->id}", $this->payload([
                'name' => 'Ukuran & Warna',
                'allow_multiple' => 1,
                'price_mode' => 'add',
                'options' => [
                    ['label' => '39', 'price' => 5000, 'stock' => 3],
                ],
            ]))
            ->assertRedirect(route('products.index'));

        $variant->refresh();

        $this->assertSame('Ukuran & Warna', $variant->name);
        $this->assertTrue($variant->allow_multiple);
        $this->assertSame('add', $variant->price_mode);
        $this->assertSame(1, $variant->options()->count());
        $this->assertSame('39', $variant->options()->first()->label);
        // Opsi lama di-soft-delete, bukan dihapus fisik.
        $this->assertSame(2, ProductVariantOption::onlyTrashed()->count());
    }

    public function test_owner_can_delete_variant_and_its_options(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload());

        $variant = ProductVariant::firstOrFail();
        $optionIds = $variant->options()->pluck('id')->all();

        $this->actingAs(User::factory()->owner()->create())
            ->delete("/settings/variants/{$variant->id}")
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('product_variants', ['id' => $variant->id]);

        foreach ($optionIds as $id) {
            $this->assertSoftDeleted('product_variant_options', ['id' => $id]);
        }
    }

    public function test_product_page_embeds_variant_toggle_and_variant_data(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/products/{$this->product->id}/variants", $this->payload());

        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/products')
            ->assertOk()
            ->assertSee('Produk Memiliki Varian')
            ->assertSee('data-product-has-variants', false)
            ->assertSee('data-product-variants=', false)
            ->assertSee('data-product-variant-template', false)
            ->assertSee('Tambah Varian');
    }

    public function test_owner_can_create_product_with_variants_in_one_form(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', [
                'name' => 'Serum Var',
                'category_id' => $this->product->category_id,
                'price' => 125000,
                'unit' => 'pcs',
                'manage_stock' => 1,
                'stock' => 10,
                'min_stock' => 2,
                'is_active' => 1,
                'has_variants' => 1,
                'variants' => [
                    [
                        'name' => 'Volume',
                        'is_required' => 1,
                        'price_mode' => 'replace',
                        'options' => [
                            ['label' => '30ml', 'price' => 125000, 'stock' => 5],
                            ['label' => '50ml', 'price' => 150000, 'stock' => 3],
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Serum Var')->firstOrFail();
        $this->assertSame(0, $product->stock, 'Stok produk induk tidak dipakai saat bervarian.');
        $this->assertSame(1, $product->variants()->count());
        $this->assertSame(2, $product->variants()->first()->options()->count());
        $this->assertSame('30ml', $product->variants()->first()->options()->orderBy('id')->first()->label);
    }

    public function test_has_variants_requires_at_least_one_variant(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products', [
                'name' => 'Serum Var',
                'category_id' => $this->product->category_id,
                'price' => 125000,
                'unit' => 'pcs',
                'is_active' => 1,
                'has_variants' => 1,
                'variants' => [],
            ])
            ->assertSessionHasErrors('variants');

        $this->assertDatabaseMissing('products', ['name' => 'Serum Var']);
    }

    public function test_owner_can_update_variants_from_product_form_and_remove_them(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post("/settings/products/{$this->product->id}/variants", $this->payload());
        $variant = ProductVariant::firstOrFail();

        // Tambah opsi baru lewat form produk (varian lama dikirim dengan id → diperbarui).
        $this->actingAs($owner)
            ->put("/settings/products/{$this->product->id}", [
                'name' => $this->product->name,
                'category_id' => $this->product->category_id,
                'price' => 125000,
                'unit' => 'pcs',
                'manage_stock' => 1,
                'stock' => 10,
                'min_stock' => 2,
                'is_active' => 1,
                'has_variants' => 1,
                'variants' => [[
                    'id' => $variant->id,
                    'name' => 'Ukuran Baru',
                    'is_required' => 0,
                    'allow_multiple' => 1,
                    'price_mode' => 'add',
                    'options' => [
                        ['label' => '39', 'price' => 5000, 'stock' => 4],
                    ],
                ]],
            ])
            ->assertRedirect(route('products.index'));

        $variant->refresh();
        $this->assertSame('Ukuran Baru', $variant->name);
        $this->assertFalse($variant->is_required);
        $this->assertTrue($variant->allow_multiple);
        $this->assertSame('add', $variant->price_mode);
        $this->assertSame(['39'], $variant->options()->pluck('label')->all());

        // Matikan toggle varian → seluruh varian di-soft-delete.
        $this->actingAs($owner)
            ->put("/settings/products/{$this->product->id}", [
                'name' => $this->product->name,
                'category_id' => $this->product->category_id,
                'price' => 125000,
                'unit' => 'pcs',
                'manage_stock' => 1,
                'stock' => 10,
                'min_stock' => 2,
                'is_active' => 1,
            ])
            ->assertRedirect(route('products.index'));

        $this->assertSame(0, $this->product->variants()->count());
        $this->assertSoftDeleted('product_variants', ['id' => $variant->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ukuran',
            'is_required' => 1,
            'price_mode' => 'replace',
            'options' => [
                ['label' => '37', 'price' => 125000, 'cost_price' => 75000, 'stock' => 5],
                ['label' => '38', 'price' => 130000, 'stock' => 3],
            ],
        ], $overrides);
    }
}
