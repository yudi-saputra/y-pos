<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->owner()->create());
    }

    public function test_root_renders_dummy_pos_shell(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Kasir')
            ->assertSee('Checkout')
            ->assertSee('Laporan')
            ->assertSee('Pengaturan')
            ->assertDontSee('data-sync-button', false)
            ->assertSee('data-sync-status', false)
            ->assertSee('Keluar');
    }

    public function test_owner_nav_has_four_tabs(): void
    {
        $nav = $this->navOf('/');

        $this->assertSame(4, substr_count($nav, '<a href='));
        $this->assertStringContainsString(route('settings.index'), $nav);
        $this->assertStringContainsString('Laporan', $nav);
    }

    public function test_kasir_nav_only_shows_tabs_the_kasir_may_open(): void
    {
        $this->actingAs(User::factory()->kasir()->create());
        $nav = $this->navOf('/reports/transactions');

        $this->assertSame(3, substr_count($nav, '<a href='));
        $this->assertStringContainsString('Riwayat', $nav);
        $this->assertStringNotContainsString('Pengaturan', $nav);
        $this->assertStringNotContainsString('Segera hadir', $nav);
        $this->assertSame(1, substr_count($nav, 'aria-current="page"'));
    }

    private function navOf(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('~<nav [^>]*aria-label="Navigasi utama">.*?</nav>~s', $html, $match);

        return $match[0] ?? '';
    }

    public function test_shell_uses_ypos_design_tokens(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('#2563EB', $html);
        $this->assertStringContainsString('var(--color-primary-600)', $html);
    }
}
