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
            ->assertSee('Online')
            ->assertSee('Keluar');
    }

    public function test_shell_uses_ypos_design_tokens(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('#2563EB', $html);
        $this->assertStringContainsString('var(--color-primary-600)', $html);
    }
}
