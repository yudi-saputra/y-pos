<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Seeder khusus untuk E2E test (Playwright): menyediakan produk dengan
 * nama/harga/stok deterministik supaya skenario POS tidak bergantung pada
 * data manual di DB dev. Jalankan manual: `php artisan db:seed --class=TestProductSeeder`.
 * Idempotent (updateOrCreate by name) supaya aman dijalankan berkali-kali.
 */
class TestProductSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::firstOrCreate(['name' => 'Skincare'], ['icon' => 'heart']);

        Product::updateOrCreate(
            ['name' => 'Produk Tes E2E'],
            [
                'category_id' => $category->id,
                'price' => 20000,
                'cost_price' => 10000,
                'unit' => 'pcs',
                'manage_stock' => true,
                'stock' => 100,
                'min_stock' => 5,
                'is_priority' => false,
                'is_active' => true,
            ]
        );
    }
}
