<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Receivable;
use App\Models\ReceivablePayment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceivableTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Customer $customer;

    private Receivable $receivable;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->owner = User::factory()->owner()->create();
        $this->customer = Customer::create(['name' => 'Budi', 'phone' => '08123456789', 'type' => 'reguler']);

        $transaction = Transaction::create([
            'uuid' => 'tx-kasbon',
            'invoice_no' => 'INV-KASBON-1',
            'device_id' => 'dev-1',
            'kasir_id' => $this->owner->id,
            'customer_id' => $this->customer->id,
            'subtotal' => 250000,
            'total' => 250000,
            'payment_method' => 'kasbon',
            'paid_amount' => 0,
            'status' => 'kasbon',
        ]);

        $this->receivable = Receivable::create([
            'transaction_id' => $transaction->id,
            'customer_id' => $this->customer->id,
            'customer_name' => 'Budi',
            'total_amount' => 250000,
            'paid_amount' => 0,
            'remaining' => 250000,
            'status' => Receivable::STATUS_BELUM_LUNAS,
        ]);
    }

    public function test_kasir_cannot_access_receivables(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/settings/receivables')
            ->assertForbidden();
    }

    public function test_owner_sees_receivable_with_stats(): void
    {
        $this->actingAs($this->owner)
            ->get('/settings/receivables')
            ->assertOk()
            ->assertSee('Kelola Piutang')
            ->assertSee('Total Piutang')
            ->assertSee('Rp250.000')
            ->assertSee('Budi')
            ->assertSee('INV-KASBON-1')
            ->assertSee('Belum Lunas');
    }

    public function test_empty_state_shows_when_no_receivables(): void
    {
        $this->receivable->update(['status' => Receivable::STATUS_LUNAS, 'remaining' => 0]);

        $this->actingAs($this->owner)
            ->get('/settings/receivables')
            ->assertOk()
            ->assertSee('Tidak ada piutang')
            ->assertSee('Lihat Semua Periode');
    }

    public function test_partial_payment_reduces_remaining_and_stays_unpaid(): void
    {
        $this->actingAs($this->owner)
            ->post("/settings/receivables/{$this->receivable->id}/payments", [
                'amount' => 100000,
                'method' => 'tunai',
                'paid_at' => now()->format('Y-m-d'),
                'note' => 'Cicilan pertama',
            ])
            ->assertRedirect(route('receivables.index'));

        $this->receivable->refresh();

        $this->assertSame('100000.00', $this->receivable->paid_amount);
        $this->assertSame('150000.00', $this->receivable->remaining);
        $this->assertSame(Receivable::STATUS_BELUM_LUNAS, $this->receivable->status);
        $this->assertSame(1, ReceivablePayment::count());
    }

    public function test_full_payment_marks_receivable_as_paid(): void
    {
        $this->actingAs($this->owner)
            ->post("/settings/receivables/{$this->receivable->id}/payments", [
                'amount' => 250000,
                'method' => 'transfer',
                'paid_at' => now()->format('Y-m-d'),
            ])
            ->assertRedirect(route('receivables.index'));

        $this->receivable->refresh();

        $this->assertSame('250000.00', $this->receivable->paid_amount);
        $this->assertSame('0.00', $this->receivable->remaining);
        $this->assertSame(Receivable::STATUS_LUNAS, $this->receivable->status);

        // Piutang lunas hilang dari daftar belum lunas.
        $this->actingAs($this->owner)
            ->get('/settings/receivables?period=all')
            ->assertOk()
            ->assertSee('Tidak ada piutang');
    }

    public function test_payment_cannot_exceed_remaining(): void
    {
        $this->actingAs($this->owner)
            ->post("/settings/receivables/{$this->receivable->id}/payments", [
                'amount' => 300000,
                'method' => 'tunai',
                'paid_at' => now()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('amount');

        $this->receivable->refresh();
        $this->assertSame('250000.00', $this->receivable->remaining);
        $this->assertSame(0, ReceivablePayment::count());
    }

    public function test_payment_validation_requires_fields(): void
    {
        $this->actingAs($this->owner)
            ->post("/settings/receivables/{$this->receivable->id}/payments", ['amount' => '', 'method' => '', 'paid_at' => ''])
            ->assertSessionHasErrors(['amount', 'method', 'paid_at']);
    }

    public function test_paid_receivable_cannot_be_paid_again(): void
    {
        $this->receivable->update([
            'paid_amount' => 250000,
            'remaining' => 0,
            'status' => Receivable::STATUS_LUNAS,
        ]);

        $this->actingAs($this->owner)
            ->post("/settings/receivables/{$this->receivable->id}/payments", [
                'amount' => 1000,
                'method' => 'tunai',
                'paid_at' => now()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, ReceivablePayment::count());
    }

    public function test_search_by_customer_name_or_phone(): void
    {
        $other = Customer::create(['name' => 'Siti', 'phone' => '08999999999', 'type' => 'reguler']);
        $tx = Transaction::create([
            'uuid' => 'tx-kasbon-2',
            'invoice_no' => 'INV-KASBON-2',
            'device_id' => 'dev-1',
            'kasir_id' => $this->owner->id,
            'customer_id' => $other->id,
            'subtotal' => 50000,
            'total' => 50000,
            'payment_method' => 'kasbon',
            'status' => 'kasbon',
        ]);
        Receivable::create([
            'transaction_id' => $tx->id,
            'customer_id' => $other->id,
            'customer_name' => 'Siti',
            'total_amount' => 50000,
            'paid_amount' => 0,
            'remaining' => 50000,
            'status' => Receivable::STATUS_BELUM_LUNAS,
        ]);

        $this->actingAs($this->owner)
            ->get('/settings/receivables?period=all&q=siti')
            ->assertOk()
            ->assertSee('Siti')
            ->assertDontSee('INV-KASBON-1');

        $this->actingAs($this->owner)
            ->get('/settings/receivables?period=all&q=08123456789')
            ->assertOk()
            ->assertSee('INV-KASBON-1')
            ->assertDontSee('INV-KASBON-2');
    }

    public function test_period_filter_excludes_old_receivables(): void
    {
        $this->receivable->forceFill(['created_at' => now()->subDays(60)])->save();

        $this->actingAs($this->owner)
            ->get('/settings/receivables?period=7d')
            ->assertOk()
            ->assertSee('Tidak ada piutang');

        $this->actingAs($this->owner)
            ->get('/settings/receivables?period=all')
            ->assertOk()
            ->assertSee('INV-KASBON-1');
    }
}
