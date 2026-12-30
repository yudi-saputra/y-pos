<?php

namespace Tests\Feature;

use App\Models\QrisSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrisSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_nav_qris_button_shows_active_image(): void
    {
        QrisSetting::current()->update(['merchant_name' => 'Toko Budi', 'image_path' => 'qris/merchant.png', 'is_active' => true]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('data-qris-open', false)
            ->assertSee('qris/merchant.png', false)
            ->assertSee('Toko Budi');
    }

    public function test_inactive_qris_is_hidden_and_kasir_is_told_to_ask_owner(): void
    {
        QrisSetting::current()->update(['image_path' => 'qris/merchant.png', 'is_active' => false]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertOk()
            ->assertDontSee('qris/merchant.png', false)
            ->assertSee('Hubungi pemilik toko.');
    }

    public function test_owner_gets_link_to_qris_settings_when_not_configured(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Buka Kelola QRIS');
    }
}
