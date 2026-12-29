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

    public function test_pos_page_renders_product_grid_with_progress_bar(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $html = $this->get('/')->assertOk()->getContent();

        // Fase 3: skeleton demo diganti grid produk nyata; progress bar tetap ada.
        $this->assertStringContainsString('data-pos-grid', $html);
        $this->assertStringContainsString('data-pos-search', $html);
        $this->assertStringContainsString('data-page-progress', $html);
    }

    public function test_skeleton_component_can_still_be_used_for_future_loading_states(): void
    {
        $html = $this->blade('<x-skeleton class="h-4 w-1/2" />');

        $html->assertSee('class="skeleton', false);
    }
}
