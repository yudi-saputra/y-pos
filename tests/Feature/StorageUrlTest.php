<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\QrisSetting;
use App\Models\ReceiptSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regresi: URL media upload harus root-relative (`/storage/...`) agar tidak
 * bergantung APP_URL. Dulu memakai `Storage::disk('public')->url()` yang
 * menghasilkan `http://localhost/storage/...` sementara app dibuka di
 * `http://127.0.0.1:8000` → browser blokir gambar (ERR_BLOCKED_BY_ORB).
 */
class StorageUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_public_disk_url_is_root_relative(): void
    {
        $url = Storage::disk('public')->url('qris/contoh.png');

        $this->assertSame('/storage/qris/contoh.png', $url);
        $this->assertStringStartsNotWith('http', $url);
    }

    public function test_public_disk_url_ignores_app_url(): void
    {
        config(['app.url' => 'https://contoh-toko.id']);

        // Tetap relatif walau APP_URL diganti (host bisa beda saat dev/reverse proxy).
        $this->assertSame('/storage/products/a.jpg', Storage::disk('public')->url('products/a.jpg'));
    }

    public function test_qris_page_renders_relative_image_url_after_upload(): void
    {
        Storage::fake('public');

        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put('/settings/qris', [
                'merchant_name' => 'Toko Budi',
                'is_active' => 1,
                'image' => UploadedFile::fake()->image('qris.png'),
            ])
            ->assertRedirect(route('settings.qris'));

        $qris = QrisSetting::current();
        $this->assertNotNull($qris->image_path);

        $html = $this->actingAs($owner)->get('/settings/qris')->assertOk()->getContent();

        $this->assertStringContainsString('src="/storage/'.$qris->image_path.'"', $html);
        $this->assertStringNotContainsString('http://localhost/storage', $html);
    }

    public function test_product_image_and_receipt_logo_use_relative_url(): void
    {
        $category = Category::create(['name' => 'Skincare']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Serum',
            'price' => 100000,
            'unit' => 'pcs',
            'manage_stock' => true,
            'stock' => 5,
            'min_stock' => 1,
            'image_path' => 'products/serum.jpg',
            'is_active' => true,
        ]);

        ReceiptSetting::current()->update(['logo_path' => 'receipt/logo.png']);

        $html = $this->actingAs(User::factory()->kasir()->create())->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('src="/storage/products/serum.jpg"', $html);

        $receipt = $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/receipt/preview')
            ->assertOk()
            ->getContent();

        // Preview Struk owner-only; pastikan logo memakai URL relatif.
        $this->assertStringContainsString('src="/storage/receipt/logo.png"', $receipt);
        $this->assertStringNotContainsString('http://localhost/storage', $receipt);
    }
}
