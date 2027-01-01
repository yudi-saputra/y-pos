<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function products(): array
    {
        $category = Category::create(['name' => 'Skincare']);

        return array_map(fn (string $name) => Product::create(['category_id' => $category->id, 'name' => $name, 'price' => 1000, 'unit' => 'pcs']), ['A', 'B', 'C']);
    }

    public function test_owner_deletes_selected_then_all_products(): void
    {
        [$a, $b, $c] = $this->products();
        $this->actingAs(User::factory()->owner()->create());

        $this->delete('/settings/products', ['ids' => [$a->id, $b->id]])->assertSessionHas('status', '2 produk dihapus.');
        $this->assertSoftDeleted($a);
        $this->assertNotSoftDeleted($c);

        $this->delete('/settings/products', ['all' => 1])->assertSessionHas('status', '1 produk dihapus.');
        $this->assertSame(0, Product::count());
    }

    public function test_empty_selection_and_kasir_delete_nothing(): void
    {
        $this->products();

        $this->actingAs(User::factory()->owner()->create())->delete('/settings/products', [])->assertSessionHasErrors('ids');
        $this->actingAs(User::factory()->kasir()->create())->delete('/settings/products', ['all' => 1])->assertForbidden();

        $this->assertSame(3, Product::count());
    }
}
