<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_gets_the_quick_menu_on_the_cashier_screen(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/')
            ->assertOk()->assertSee('Menu Pintas')->assertSee(route('products.index').'#tambah', false);

        $this->actingAs(User::factory()->kasir()->create())->get('/')
            ->assertOk()->assertDontSee('Menu Pintas');
    }
}
