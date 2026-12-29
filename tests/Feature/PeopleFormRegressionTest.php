<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeopleFormRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs($this->owner = User::factory()->owner()->create());
    }

    public function test_forms_send_zero_when_active_toggle_is_off(): void
    {
        foreach (['/settings/cashiers', '/settings/customers'] as $url) {
            $this->get($url)->assertSee('<input type="hidden" name="is_active" value="0">', false);
        }
    }

    public function test_failed_cashier_edit_reopens_as_edit(): void
    {
        $kasir = User::factory()->kasir()->create();

        $html = $this->from('/settings/cashiers')->followingRedirects()
            ->put("/settings/cashiers/{$kasir->id}", ['cashier_id' => $kasir->id, 'name' => ''])
            ->getContent();

        $this->assertMatchesRegularExpression('#<form[^>]+action="'.preg_quote(route('cashiers.update', $kasir), '#').'"[^>]+data-cashier-modal-form#', $html);
        $this->assertDoesNotMatchRegularExpression('#id="cashier-password"[^>]+\srequired#', $html);
    }

    public function test_failed_customer_edit_reopens_as_edit(): void
    {
        $customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'type' => 'reguler']);

        $html = $this->from('/settings/customers')->followingRedirects()
            ->put("/settings/customers/{$customer->id}", ['customer_id' => $customer->id, 'name' => ''])
            ->getContent();

        $this->assertMatchesRegularExpression('#<form[^>]+action="'.preg_quote(route('customers.update', $customer), '#').'"[^>]+data-customer-modal-form#', $html);
    }

    public function test_owner_cannot_deactivate_own_account_from_form(): void
    {
        $this->put("/settings/cashiers/{$this->owner->id}", [
            'name' => $this->owner->name, 'email' => $this->owner->email, 'phone' => '0812', 'is_active' => '0',
        ]);

        $this->assertTrue($this->owner->fresh()->is_active);
    }
}
