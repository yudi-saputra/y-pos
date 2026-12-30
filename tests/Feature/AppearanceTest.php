<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_changes_theme_for_every_account(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/appearance', ['theme' => 'maroon'])
            ->assertRedirect('/settings/appearance');

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertSee('data-theme="maroon"', false)
            ->assertSee('#800020', false);
    }

    public function test_unknown_theme_is_rejected_and_kasir_cannot_change_it(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/settings/appearance', ['theme' => 'purple'])
            ->assertSessionHasErrors('theme');

        $this->actingAs(User::factory()->kasir()->create())
            ->put('/settings/appearance', ['theme' => 'maroon'])
            ->assertForbidden();
    }
}
