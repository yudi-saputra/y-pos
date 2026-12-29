<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_kasir_cannot_access_cashier_management(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings/cashiers')
            ->assertForbidden();
    }

    public function test_owner_can_see_cashiers_with_stats_and_active_card(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Budi Owner']);
        User::factory()->kasir()->create(['name' => 'Siti Kasir', 'is_active' => true]);
        User::factory()->kasir()->create(['name' => 'Joko Nonaktif', 'is_active' => false]);

        $this->actingAs($owner)
            ->get('/settings/cashiers')
            ->assertOk()
            ->assertSee('Kelola Kasir')
            ->assertSee('Kasir Aktif (Sedang Bertugas)')
            ->assertSee('Budi Owner')
            ->assertSee('Siti Kasir')
            ->assertSee('Total Kasir');
    }

    public function test_owner_can_create_kasir_with_role_kasir(): void
    {
        $owner = User::factory()->owner()->create(['business_id' => null]);

        $this->actingAs($owner)
            ->post('/settings/cashiers', [
                'name' => 'Siti Kasir',
                'email' => 'siti@example.com',
                'phone' => '08123456789',
                'password' => 'secret1',
                'is_active' => 1,
            ])
            ->assertRedirect(route('cashiers.index'));

        $cashier = User::where('email', 'siti@example.com')->firstOrFail();

        $this->assertSame('Siti Kasir', $cashier->name);
        $this->assertSame('kasir', $cashier->role);
        $this->assertTrue($cashier->is_active);
        $this->assertNotNull($cashier->uuid);
        $this->assertSame($owner->business_id, $cashier->business_id);
        $this->assertTrue(password_verify('secret1', $cashier->getRawOriginal('password')));
    }

    public function test_created_kasir_can_login_and_is_restricted_to_pos(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post('/settings/cashiers', [
            'name' => 'Siti Kasir',
            'email' => 'siti@example.com',
            'phone' => '08123456789',
            'password' => 'secret1',
            'is_active' => 1,
        ]);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'siti@example.com',
            'password' => 'secret1',
        ])->assertRedirect(route('pos.index'));

        $this->get('/settings/categories')->assertForbidden();
    }

    public function test_name_email_phone_and_password_are_required(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/cashiers', [])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'password']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'siti@example.com']);

        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/cashiers', [
                'name' => 'Kasir Baru',
                'email' => 'siti@example.com',
                'phone' => '08123456789',
                'password' => 'secret1',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_owner_can_update_kasir_without_changing_password(): void
    {
        $cashier = User::factory()->kasir()->create([
            'name' => 'Siti Kasir',
            'email' => 'siti@example.com',
            'phone' => '08123456789',
            'password' => 'secret1',
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/cashiers/{$cashier->id}", [
                'name' => 'Siti Baru',
                'email' => 'siti@example.com',
                'phone' => '08999999999',
                'password' => '',
                'is_active' => 0,
            ])
            ->assertRedirect(route('cashiers.index'));

        $cashier->refresh();

        $this->assertSame('Siti Baru', $cashier->name);
        $this->assertSame('08999999999', $cashier->phone);
        $this->assertFalse($cashier->is_active);
        $this->assertTrue(password_verify('secret1', $cashier->getRawOriginal('password')));
    }

    public function test_updating_password_changes_it(): void
    {
        $cashier = User::factory()->kasir()->create([
            'email' => 'siti@example.com',
            'password' => 'secret1',
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/cashiers/{$cashier->id}", [
                'name' => $cashier->name,
                'email' => $cashier->email,
                'phone' => '08123456789',
                'password' => 'newpass1',
                'is_active' => 1,
            ])
            ->assertRedirect(route('cashiers.index'));

        $this->assertTrue(password_verify('newpass1', $cashier->fresh()->getRawOriginal('password')));
    }

    public function test_owner_can_toggle_kasir_active(): void
    {
        $cashier = User::factory()->kasir()->create(['is_active' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/cashiers/{$cashier->id}/toggle")
            ->assertRedirect(route('cashiers.index'));

        $this->assertFalse($cashier->fresh()->is_active);
    }

    public function test_inactive_kasir_cannot_login(): void
    {
        $cashier = User::factory()->kasir()->create([
            'email' => 'siti@example.com',
            'password' => 'secret1',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'siti@example.com',
            'password' => 'secret1',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_owner_can_delete_kasir(): void
    {
        $cashier = User::factory()->kasir()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->delete("/settings/cashiers/{$cashier->id}")
            ->assertRedirect(route('cashiers.index'));

        $this->assertSoftDeleted('users', ['id' => $cashier->id]);
    }

    public function test_owner_cannot_delete_or_deactivate_own_account(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->delete("/settings/cashiers/{$owner->id}")
            ->assertRedirect(route('cashiers.index'))
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->post("/settings/cashiers/{$owner->id}/toggle")
            ->assertRedirect(route('cashiers.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $owner->id]);
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_cashiers_can_be_searched_by_name(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->kasir()->create(['name' => 'Siti Kasir']);
        User::factory()->kasir()->create(['name' => 'Joko Kasir']);

        $this->actingAs($owner)
            ->get('/settings/cashiers?q=siti')
            ->assertOk()
            ->assertSee('Siti Kasir')
            ->assertDontSee('Joko Kasir');
    }
}
