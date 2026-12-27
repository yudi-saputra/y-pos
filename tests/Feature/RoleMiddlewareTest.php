<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['role:owner'])->get('/_test/owner-only', fn () => 'ok');
    }

    public function test_guest_is_forbidden(): void
    {
        $this->get('/_test/owner-only')->assertForbidden();
    }

    public function test_kasir_is_forbidden_from_owner_route(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get('/_test/owner-only')
            ->assertForbidden();
    }

    public function test_owner_can_access_owner_route(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/_test/owner-only')
            ->assertOk()
            ->assertSee('ok');
    }

    public function test_inactive_user_is_forbidden(): void
    {
        $owner = User::factory()->owner()->create(['is_active' => false]);

        $this->actingAs($owner)
            ->get('/_test/owner-only')
            ->assertForbidden();
    }
}
