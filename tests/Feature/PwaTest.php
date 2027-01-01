<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_manifest_is_valid_json_with_icons(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('Y-POS', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#2563EB', $manifest['theme_color']);
        $this->assertNotEmpty($manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
    }

    public function test_maroon_theme_uses_maroon_logo_favicon_and_manifest(): void
    {
        BusinessSetting::create(['name' => 'Toko', 'theme' => 'maroon']);
        User::factory()->owner()->create();

        $this->get('/login')
            ->assertSee('icons/maroon/logo.svg', false)
            ->assertSee('icons/maroon/favicon.ico', false)
            ->assertSee('icons/maroon/apple-touch-icon.png', false)
            ->assertSee('manifest-maroon.json', false);

        $manifest = json_decode((string) file_get_contents(public_path('manifest-maroon.json')), true);
        $this->assertSame('#800020', $manifest['theme_color']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_file_exists_and_precaches_shell(): void
    {
        $sw = (string) file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("addEventListener('install'", $sw);
        $this->assertStringContainsString("addEventListener('fetch'", $sw);
        $this->assertStringContainsString("addEventListener('activate'", $sw);
        $this->assertStringContainsString('/manifest.json', $sw);
        // API tidak boleh di-cache (offline-first ada di IndexedDB/outbox).
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $sw);
    }

    public function test_app_shell_layouts_link_manifest_and_register_service_worker(): void
    {
        $appJs = (string) file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("serviceWorker.register('/sw.js')", $appJs);

        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('/manifest.json', false)
            ->assertSee('apple-touch-icon', false);

        auth()->logout();

        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="manifest"', false);
    }

    public function test_sync_engine_has_backoff_and_failure_log(): void
    {
        $js = (string) file_get_contents(resource_path('js/pos-offline.js'));

        $this->assertStringContainsString('MAX_ATTEMPTS', $js);
        $this->assertStringContainsString('backoffMs', $js);
        $this->assertStringContainsString('next_attempt_at', $js);
        $this->assertStringContainsString('sync_log', $js);
        $this->assertStringContainsString('listFailedOps', $js);
        $this->assertStringContainsString('retryFailedOps', $js);
    }

    public function test_settings_shows_sync_queue_and_retry_control(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/settings')
            ->assertOk()
            ->assertSee('data-sync-queue', false)
            ->assertSee('data-sync-retry', false);
    }
}
