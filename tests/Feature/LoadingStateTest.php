<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoadingStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_skeleton_component_renders_shimmer_block(): void
    {
        $html = $this->blade('<x-skeleton class="h-4 w-1/2" />');

        $html->assertSee('skeleton', false);
        $html->assertSee('aria-hidden="true"', false);
        $html->assertSee('h-4 w-1/2', false);
    }

    public function test_auth_pages_include_progress_bar_and_loading_buttons(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-page-progress', false)
            ->assertSee('data-loading-text="Memproses..."', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('data-page-progress', false)
            ->assertSee('data-loading-text="Memproses..."', false);
    }

    public function test_pos_page_renders_skeleton_before_content(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-loading-skeleton', $html);
        $this->assertStringContainsString('data-loaded-content', $html);
        $this->assertStringContainsString('class="skeleton', $html);
        $this->assertStringContainsString('data-page-progress', $html);
    }
}
