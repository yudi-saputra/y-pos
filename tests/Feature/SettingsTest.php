<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\OnboardingController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->withCookie(OnboardingController::COOKIE, '1')
            ->get('/settings')
            ->assertRedirect(route('login'));
    }

    public function test_kasir_cannot_open_settings_hub(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings')
            ->assertForbidden();
    }

    public function test_owner_sees_settings_hub_with_tabs_and_menu(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings')
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('Kelola')
            ->assertSee('Bisnis')
            ->assertSee('Aplikasi')
            ->assertSee('Sinkronisasi Cloud')
            ->assertSee('Kelola Kategori')
            ->assertSee('Kelola Produk')
            ->assertSee('Kelola Diskon')
            ->assertSee('Kelola Kasir');
    }

    public function test_menu_links_to_master_data_pages(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings')
            ->assertOk()
            ->assertSee(route('categories.index'), false)
            ->assertSee(route('products.index'), false)
            ->assertSee(route('discounts.index'), false)
            ->assertSee(route('cashiers.index'), false);
    }

    public function test_business_and_app_tabs_render_their_content(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/settings?tab=bisnis')
            ->assertOk()
            ->assertSee('Nama Bisnis')
            ->assertDontSee('Kelola Kategori');

        $this->actingAs($owner)
            ->get('/settings?tab=aplikasi')
            ->assertOk()
            ->assertSee('Versi Aplikasi');
    }

    public function test_unknown_tab_falls_back_to_kelola(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings?tab=bogus')
            ->assertOk()
            ->assertSee('Kelola Kategori');
    }

    public function test_bottom_nav_links_are_real_routes(): void
    {
        $owner = User::factory()->owner()->create();

        $html = $this->actingAs($owner)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('pos.index').'"', $html);
        $this->assertStringContainsString('href="'.route('settings.index').'"', $html);
        // Tab yang halamannya belum ada tidak boleh memakai href="#".
        $this->assertStringNotContainsString('href="#"', $html);
    }

    public function test_kasir_bottom_nav_does_not_link_to_settings(): void
    {
        $html = $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('href="'.route('settings.index').'"', $html);
        $this->assertStringContainsString('href="'.route('pos.index').'"', $html);
    }

    public function test_settings_pages_link_back_to_hub(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (['/settings/categories', '/settings/products', '/settings/discounts', '/settings/cashiers'] as $url) {
            $this->actingAs($owner)
                ->get($url)
                ->assertOk()
                ->assertSee(route('settings.index'), false);
        }
    }
}
