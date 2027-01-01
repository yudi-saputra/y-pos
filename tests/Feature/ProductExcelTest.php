<?php

namespace Tests\Feature;

use App\Exports\ProductsExport;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ProductExcelTest extends TestCase
{
    use RefreshDatabase;

    private function import(array $lines)
    {
        $csv = implode(',', ProductsExport::HEADINGS)."\n".implode("\n", $lines);

        return $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/products/import', ['file' => UploadedFile::fake()->createWithContent('produk.csv', $csv)]);
    }

    public function test_import_creates_plain_and_variant_products_with_stock(): void
    {
        $this->import([
            'Serum,Skincare,Rp85.000,50000,pcs,20,5,,Ya,,,,',
            'Flatshoes,Flatshoes,120000,70000,pair,10,2,,Ya,Ukuran,38,Ganti,120000',
            'Flatshoes,,,70000,pair,8,,,,Ukuran,39,Ganti,125000',
            'Jasa Bungkus,Lainnya,5000,,pcs,Tak Terbatas,,,Ya,,,,',
        ])->assertRedirect('/settings/products')->assertSessionHas('status', '3 produk berhasil diimpor.');

        $serum = Product::where('name', 'Serum')->sole();
        $this->assertSame(20, $serum->stock);
        $this->assertSame('85000.00', $serum->price);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $serum->id, 'qty' => 20]);

        $options = Product::where('name', 'Flatshoes')->sole()->variants()->sole()->options()->orderBy('label')->get();
        $this->assertSame([10, 8], $options->pluck('stock')->all());
        $this->assertFalse(Product::where('name', 'Jasa Bungkus')->sole()->manage_stock);
        $this->assertSame(3, Category::count());
    }

    public function test_import_skips_existing_names_and_reports_bad_rows_without_half_products(): void
    {
        $category = Category::create(['name' => 'Skincare']);
        Product::create(['category_id' => $category->id, 'name' => 'Serum', 'price' => 1000, 'unit' => 'pcs']);

        $this->import([
            'serum,Skincare,999999,,pcs,5,,,,,,,',
            'Toner,Skincare,50000,,pcs,5,,,,Ukuran,S,Ganti,50000',
            'Toner,,,,pcs,abc,,,,Ukuran,M,Ganti,55000',
        ])->assertSessionHas('status', fn (string $status) => str_contains($status, '0 produk berhasil')
            && str_contains($status, '1 dilewati') && str_contains($status, 'Baris 4: Stok harus angka bulat'));

        $this->assertSame(1, Product::count());
        $this->assertSame('1000.00', Product::sole()->price);
    }

    public function test_owner_downloads_export_and_template_but_kasir_cannot(): void
    {
        Excel::fake();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get('/settings/products/export')->assertOk();
        $this->actingAs($owner)->get('/settings/products/template')->assertOk();
        Excel::assertDownloaded('template-produk.xlsx');

        $this->actingAs(User::factory()->kasir()->create())->get('/settings/products/export')->assertForbidden();
    }
}
