<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_kasir_cannot_access_discounts(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings/discounts')
            ->assertForbidden();
    }

    public function test_owner_can_see_discounts_with_stats(): void
    {
        Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20, 'is_active' => true]);
        Discount::create(['name' => 'Promo', 'type' => 'nominal', 'value' => 5000, 'is_active' => false]);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/settings/discounts')
            ->assertOk()
            ->assertSee('Kelola Diskon')
            ->assertSee('Reseller')
            ->assertSee('20%')
            ->assertSee('Rp5.000')
            ->assertSee('Total Diskon')
            ->assertSee('Aktif')
            ->assertSee('Nominal');
    }

    public function test_owner_can_create_percent_discount(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', [
                'name' => 'Reseller',
                'type' => 'percent',
                'value' => 20,
                'is_active' => 1,
            ])
            ->assertRedirect(route('discounts.index'));

        $discount = Discount::firstOrFail();
        $this->assertSame('Reseller', $discount->name);
        $this->assertSame('percent', $discount->type);
        $this->assertSame('20.00', $discount->value);
        $this->assertNotNull($discount->uuid);
        $this->assertTrue($discount->is_active);
    }

    public function test_owner_can_create_nominal_discount(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', [
                'name' => 'Promo',
                'type' => 'nominal',
                'value' => 5000,
                'is_active' => 1,
            ])
            ->assertRedirect(route('discounts.index'));

        $discount = Discount::firstOrFail();
        $this->assertSame('nominal', $discount->type);
        $this->assertSame('5000.00', $discount->value);
    }

    public function test_name_and_value_are_required(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', ['name' => '', 'value' => '', 'type' => 'percent'])
            ->assertSessionHasErrors(['name', 'value']);
    }

    public function test_percent_discount_cannot_exceed_hundred(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', ['name' => 'Terlalu', 'type' => 'percent', 'value' => 150])
            ->assertSessionHasErrors('value');
    }

    public function test_nominal_discount_may_exceed_hundred(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', ['name' => 'Besar', 'type' => 'nominal', 'value' => 150000])
            ->assertRedirect(route('discounts.index'));
    }

    public function test_value_cannot_be_zero(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', ['name' => 'Nol', 'type' => 'nominal', 'value' => 0])
            ->assertSessionHasErrors('value');
    }

    public function test_duplicate_discount_name_is_rejected(): void
    {
        Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20]);

        $this->actingAs(User::factory()->owner()->create())
            ->post('/settings/discounts', ['name' => 'Reseller', 'type' => 'percent', 'value' => 10])
            ->assertSessionHasErrors('name');
    }

    public function test_owner_can_update_discount(): void
    {
        $discount = Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20, 'is_active' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->put("/settings/discounts/{$discount->id}", [
                'name' => 'Sub Agen',
                'type' => 'percent',
                'value' => 30,
                'is_active' => 0,
            ])
            ->assertRedirect(route('discounts.index'));

        $discount->refresh();
        $this->assertSame('Sub Agen', $discount->name);
        $this->assertSame('30.00', $discount->value);
        $this->assertFalse($discount->is_active);
    }

    public function test_owner_can_toggle_active(): void
    {
        $discount = Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20, 'is_active' => true]);

        $this->actingAs(User::factory()->owner()->create())
            ->post("/settings/discounts/{$discount->id}/toggle")
            ->assertRedirect(route('discounts.index'));

        $this->assertFalse($discount->fresh()->is_active);
    }

    public function test_owner_can_delete_discount(): void
    {
        $discount = Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20]);

        $this->actingAs(User::factory()->owner()->create())
            ->delete("/settings/discounts/{$discount->id}")
            ->assertRedirect(route('discounts.index'));

        $this->assertSoftDeleted('discounts', ['id' => $discount->id]);
    }

    public function test_active_scope_excludes_inactive_discounts(): void
    {
        Discount::create(['name' => 'Aktif', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        Discount::create(['name' => 'Mati', 'type' => 'percent', 'value' => 20, 'is_active' => false]);

        $this->assertSame(['Aktif'], Discount::active()->pluck('name')->all());
    }

    public function test_percent_discount_calculates_from_subtotal(): void
    {
        $discount = Discount::create(['name' => 'Reseller', 'type' => 'percent', 'value' => 20]);

        $this->assertSame(20000.0, $discount->calculate(100000));
    }

    public function test_nominal_discount_never_exceeds_subtotal(): void
    {
        $discount = Discount::create(['name' => 'Promo', 'type' => 'nominal', 'value' => 50000]);

        $this->assertSame(30000.0, $discount->calculate(30000));
    }
}
