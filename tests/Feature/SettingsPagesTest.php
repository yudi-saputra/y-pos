<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\QrisSetting;
use App\Models\ReceiptSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_kasir_cannot_open_settings_subpages(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach (['/settings/receipt', '/settings/qris'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
    }

    public function test_receipt_page_renders_defaults(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/receipt')
            ->assertOk()
            ->assertSee('Kelola Printer')
            ->assertSee('Ukuran kertas')
            ->assertSee('58mm')
            ->assertSee('80mm')
            ->assertSee('Preview Struk');
    }

    public function test_owner_can_save_receipt_settings(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/receipt', [
                'header_text' => 'Toko Budi',
                'footer_text' => 'Terima kasih',
                'watermark_text' => 'Y-POS',
                'paper_size' => '80mm',
                'show_tax' => 1,
                'show_payment_method' => 1,
                'show_notes' => 1,
                'sequential_numbering' => 1,
            ])
            ->assertRedirect(route('settings.receipt'));

        $receipt = ReceiptSetting::current();

        $this->assertSame('Toko Budi', $receipt->header_text);
        $this->assertSame('80mm', $receipt->paper_size);
        $this->assertTrue($receipt->show_tax);
        $this->assertTrue($receipt->show_payment_method);
    }

    public function test_paper_size_must_be_valid(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/receipt', ['paper_size' => '100mm'])
            ->assertSessionHasErrors('paper_size');
    }

    public function test_preview_reflects_saved_settings(): void
    {
        $owner = User::factory()->owner()->create();
        $business = BusinessSetting::create(['name' => 'Toko Budi', 'phone' => '08123']);
        $owner->update(['business_id' => $business->id]);

        $this->actingAs($owner)->put('/settings/receipt', [
            'footer_text' => 'Terima kasih sudah berbelanja',
            'watermark_text' => 'Watermark Uji',
            'paper_size' => '58mm',
        ])->assertRedirect(route('settings.receipt'));

        $this->actingAs($owner)
            ->get('/settings/receipt/preview')
            ->assertOk()
            ->assertSee('Toko Budi')
            ->assertSee('Terima kasih sudah berbelanja')
            ->assertSee('Watermark Uji');
    }

    public function test_preview_follows_sequential_numbering_toggle(): void
    {
        $owner = User::factory()->owner()->create();

        ReceiptSetting::current()->update(['sequential_numbering' => true]);

        $this->actingAs($owner)
            ->get('/settings/receipt/preview')
            ->assertOk()
            ->assertSee('No. Urut: 0001');

        $this->actingAs($owner)->put('/settings/receipt', [
            'paper_size' => '58mm',
            'sequential_numbering' => 0,
        ])->assertRedirect(route('settings.receipt'));

        $this->actingAs($owner)
            ->get('/settings/receipt/preview')
            ->assertOk()
            ->assertDontSee('No. Urut');
    }

    public function test_receipt_logo_upload_is_stored(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/receipt', [
                'paper_size' => '58mm',
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('settings.receipt'));

        $receipt = ReceiptSetting::current();
        $this->assertNotNull($receipt->logo_path);
        Storage::disk('public')->assertExists($receipt->logo_path);
    }

    public function test_receipt_logo_can_be_removed(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('receipt/logo.png', 'x');
        ReceiptSetting::current()->update(['logo_path' => 'receipt/logo.png']);

        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/receipt', ['paper_size' => '58mm', 'remove_logo' => '1'])
            ->assertRedirect(route('settings.receipt'));

        $this->assertNull(ReceiptSetting::current()->logo_path);
        Storage::disk('public')->assertMissing('receipt/logo.png');
    }

    public function test_qris_page_renders_and_saves(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/settings/qris')
            ->assertOk()
            ->assertSee('Kelola QRIS')
            ->assertSee('Belum ada QRIS');

        $this->actingAs($owner)
            ->put('/settings/qris', ['merchant_name' => 'Toko Budi', 'is_active' => 1])
            ->assertRedirect(route('settings.qris'));

        $qris = QrisSetting::current();
        $this->assertSame('Toko Budi', $qris->merchant_name);
        $this->assertTrue($qris->is_active);
    }

    public function test_qris_image_upload_is_stored(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/qris', [
                'merchant_name' => 'Toko Budi',
                'is_active' => 1,
                'image' => UploadedFile::fake()->image('qris.png'),
            ])
            ->assertRedirect(route('settings.qris'));

        $qris = QrisSetting::current();
        $this->assertNotNull($qris->image_path);
        Storage::disk('public')->assertExists($qris->image_path);
    }

    public function test_owner_can_update_business_settings(): void
    {
        $owner = User::factory()->owner()->create();
        $business = BusinessSetting::create(['name' => 'Lama']);
        $owner->update(['business_id' => $business->id]);

        $this->actingAs($owner)
            ->put('/settings/business', [
                'name' => 'Toko Budi',
                'address' => 'Jl. Merdeka 1',
                'phone' => '08123',
                'email' => 'toko@example.com',
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'bisnis']));

        $business->refresh();
        $this->assertSame('Toko Budi', $business->name);
        $this->assertSame('Jl. Merdeka 1', $business->address);
        $this->assertSame('toko@example.com', $business->email);
    }

    public function test_business_name_is_required(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/business', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_business_tab_shows_saved_values(): void
    {
        $owner = User::factory()->owner()->create();
        $business = BusinessSetting::create(['name' => 'Toko Budi']);
        $owner->update(['business_id' => $business->id]);

        $this->actingAs($owner)
            ->get('/settings?tab=bisnis')
            ->assertOk()
            ->assertSee('Toko Budi')
            ->assertSee('Nama Bisnis');
    }

    public function test_settings_header_has_back_button_and_no_avatar(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings')
            ->assertOk()
            ->assertSee('aria-label="Kembali"', false)
            ->assertSee('data-sync-queue', false)
            ->assertDontSee('data-account-menu', false);
    }

    public function test_app_tab_shows_version_logout_and_delete_account(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings?tab=aplikasi')
            ->assertOk()
            ->assertSee('Versi Aplikasi')
            ->assertSee('Y-POS 1.0.0')
            ->assertSee('Hapus Akun');
    }

    public function test_app_tab_uses_confirmation_modals_like_the_reference(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings?tab=aplikasi')
            ->assertOk()
            ->assertSee('Keluar dari Akun?')
            ->assertSee('Hapus Akun Permanen?')
            ->assertSee('Masukkan password akun Anda untuk konfirmasi:')
            ->assertSee('data-logout-modal', false)
            ->assertSee('data-delete-account-modal', false)
            ->assertSee('Batal')
            ->assertDontSee('<details', false);
    }

    public function test_sync_banner_is_clickable_with_last_sync_time(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings')
            ->assertOk()
            ->assertSee('Sinkronkan')
            ->assertSee('Terakhir:')
            ->assertSee('data-sync-trigger', false)
            ->assertSee('data-sync-last', false);
    }

    public function test_delete_account_requires_correct_password_and_confirmation(): void
    {
        $owner = User::factory()->owner()->create(['password' => 'secret1']);

        $this->actingAs($owner)
            ->delete('/settings/account', ['password' => 'wrongpass', 'confirm_text' => 'HAPUS'])
            ->assertSessionHasErrors('password');

        $this->assertNotNull($owner->fresh());

        $this->actingAs($owner)
            ->delete('/settings/account', ['password' => 'secret1', 'confirm_text' => 'salah'])
            ->assertSessionHasErrors('confirm_text');

        $this->assertNotNull($owner->fresh());
    }

    public function test_delete_account_removes_user_and_business(): void
    {
        $business = BusinessSetting::create(['name' => 'Toko Budi']);
        $owner = User::factory()->owner()->create(['password' => 'secret1', 'business_id' => $business->id]);

        $this->actingAs($owner)
            ->delete('/settings/account', ['password' => 'secret1', 'confirm_text' => 'HAPUS'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('business_settings', ['id' => $business->id]);
    }
}
