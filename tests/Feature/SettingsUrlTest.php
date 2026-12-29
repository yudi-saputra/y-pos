<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_menu_pages_live_under_settings(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        foreach (['products', 'categories', 'discounts', 'cashiers', 'customers', 'receivables'] as $page) {
            $this->assertSame(url("/settings/{$page}"), route("{$page}.index"));
            $this->get("/settings/{$page}")->assertOk();
        }
    }

    public function test_old_urls_redirect_with_path_and_query(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/products?q=serum')->assertStatus(301)->assertRedirect('/settings/products?q=serum');
        $this->get('/products/7/stock')->assertStatus(301)->assertRedirect('/settings/products/7/stock');
        $this->get('/customers/export')->assertStatus(301)->assertRedirect('/settings/customers/export');
    }
}
