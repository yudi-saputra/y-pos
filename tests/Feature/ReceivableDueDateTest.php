<?php

namespace Tests\Feature;

use App\Models\Receivable;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReceivableDueDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_receivables_are_listed_first_and_marked(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (['Belum Tempo' => today()->addDays(5), 'Sudah Lewat' => today()->subDay()] as $name => $due) {
            $transaction = (new Transaction)->forceFill([
                'uuid' => (string) Str::uuid(), 'invoice_no' => 'INV-TEST-'.$due->format('Ymd'), 'device_id' => 'qa',
                'kasir_id' => $owner->id, 'subtotal' => 1000, 'total' => 1000, 'payment_method' => 'kasbon', 'status' => 'kasbon',
            ]);
            $transaction->save();

            (new Receivable)->forceFill([
                'transaction_id' => $transaction->id, 'customer_name' => $name, 'total_amount' => 1000, 'paid_amount' => 0, 'remaining' => 1000,
                'status' => Receivable::STATUS_BELUM_LUNAS, 'due_date' => $due,
                'created_at' => $name === 'Sudah Lewat' ? now()->subDays(3) : now(),
            ])->save();
        }

        $this->actingAs($owner)
            ->get(route('receivables.index'))
            ->assertOk()
            ->assertSee('Lewat tempo')
            ->assertSeeInOrder(['Sudah Lewat', 'Belum Tempo']);
    }
}
