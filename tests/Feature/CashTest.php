<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Income;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->owner = User::factory()->owner()->create();
    }

    public function test_kasir_cannot_access_cash_page(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/reports/cash')
            ->assertForbidden();
    }

    public function test_owner_sees_empty_expense_state(): void
    {
        $this->actingAs($this->owner)
            ->get('/reports/cash')
            ->assertOk()
            ->assertSee('Total Pengeluaran')
            ->assertSee('Rp0')
            ->assertSee('Pengeluaran')
            ->assertSee('Pemasukan')
            ->assertSee('Belum ada data pengeluaran')
            ->assertSee('Hari Ini');
    }

    public function test_owner_can_store_expense(): void
    {
        $this->actingAs($this->owner)
            ->post('/reports/cash/expenses', [
                'date' => now()->format('Y-m-d'),
                'amount' => 150000,
                'category' => 'Listrik',
                'description' => 'Token listrik bulan ini',
            ])
            ->assertRedirect(route('reports.cash'));

        $expense = Expense::firstOrFail();

        $this->assertSame('Listrik', $expense->category);
        $this->assertSame('150000.00', $expense->amount);
        $this->assertNotNull($expense->uuid);
        $this->assertSame($this->owner->id, $expense->created_by);
    }

    public function test_expense_validation_requires_valid_fields(): void
    {
        $this->actingAs($this->owner)
            ->post('/reports/cash/expenses', ['date' => '', 'amount' => '', 'category' => ''])
            ->assertSessionHasErrors(['date', 'amount', 'category']);

        $this->actingAs($this->owner)
            ->post('/reports/cash/expenses', [
                'date' => now()->format('Y-m-d'),
                'amount' => 0,
                'category' => 'Listrik',
            ])
            ->assertSessionHasErrors('amount');

        $this->actingAs($this->owner)
            ->post('/reports/cash/expenses', [
                'date' => now()->format('Y-m-d'),
                'amount' => 10000,
                'category' => 'Bukan Kategori',
            ])
            ->assertSessionHasErrors('category');
    }

    public function test_owner_can_store_income(): void
    {
        $this->actingAs($this->owner)
            ->post('/reports/cash/incomes', [
                'date' => now()->format('Y-m-d'),
                'amount' => 500000,
                'category' => 'Modal',
                'description' => 'Tambah modal',
            ])
            ->assertRedirect(route('reports.cash', ['kind' => 'income']));

        $income = Income::firstOrFail();

        $this->assertSame('Modal', $income->category);
        $this->assertSame('500000.00', $income->amount);
    }

    public function test_income_validation_requires_valid_fields(): void
    {
        $this->actingAs($this->owner)
            ->post('/reports/cash/incomes', ['date' => '', 'amount' => '', 'category' => ''])
            ->assertSessionHasErrors(['date', 'amount', 'category']);
    }

    public function test_expenses_are_filtered_by_period_and_totalled(): void
    {
        Expense::create([
            'date' => now()->format('Y-m-d'),
            'amount' => 20000,
            'category' => 'Operasional',
            'description' => '-',
            'created_by' => $this->owner->id,
        ]);
        Expense::create([
            'date' => now()->subMonth()->format('Y-m-d'),
            'amount' => 990000,
            'category' => 'Sewa',
            'description' => '-',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner)
            ->get('/reports/cash?period=today')
            ->assertOk()
            ->assertSee('Rp20.000')
            ->assertDontSee('Rp990.000');

        $this->actingAs($this->owner)
            ->get('/reports/cash?period=this_month')
            ->assertOk()
            ->assertSee('Rp20.000');
    }

    public function test_income_list_is_shown_on_income_tab(): void
    {
        Income::create([
            'date' => now()->format('Y-m-d'),
            'amount' => 750000,
            'category' => 'Suntik Modal',
            'description' => 'Dari investor',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner)
            ->get('/reports/cash?kind=income')
            ->assertOk()
            ->assertSee('Total Pemasukan')
            ->assertSee('Rp750.000')
            ->assertSee('Suntik Modal')
            ->assertSee('Dari investor');
    }

    public function test_owner_can_delete_expense_and_income(): void
    {
        $expense = Expense::create([
            'date' => now()->format('Y-m-d'),
            'amount' => 30000,
            'category' => 'Gaji',
            'description' => '-',
            'created_by' => $this->owner->id,
        ]);
        $income = Income::create([
            'date' => now()->format('Y-m-d'),
            'amount' => 40000,
            'category' => 'Modal',
            'description' => '-',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner)
            ->delete("/reports/cash/expenses/{$expense->id}")
            ->assertRedirect(route('reports.cash'));

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);

        $this->actingAs($this->owner)
            ->delete("/reports/cash/incomes/{$income->id}")
            ->assertRedirect(route('reports.cash', ['kind' => 'income']));

        $this->assertSoftDeleted('incomes', ['id' => $income->id]);
    }

    public function test_saving_a_backdated_entry_redirects_to_a_period_that_shows_it(): void
    {
        $this->actingAs($this->owner)
            ->post('/reports/cash/expenses', ['date' => '2020-03-05', 'amount' => 1000, 'category' => 'Air'])
            ->assertRedirect(route('reports.cash', ['period' => 'custom', 'from' => '2020-03-05', 'to' => '2020-03-05']));
    }

    public function test_custom_date_range_filter_works(): void
    {
        Expense::create([
            'date' => '2026-01-15',
            'amount' => 45000,
            'category' => 'Air',
            'description' => 'PDAM',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner)
            ->get('/reports/cash?period=custom&from=2026-01-01&to=2026-01-31')
            ->assertOk()
            ->assertSee('01/01/2026 – 31/01/2026', false)
            ->assertSee('Rp45.000');
    }

    public function test_transactions_and_reports_pages_render(): void
    {
        $this->actingAs($this->owner)
            ->get('/reports/transactions')
            ->assertOk()
            ->assertSee('Tidak ada transaksi');

        $this->actingAs($this->owner)
            ->get('/reports')
            ->assertOk()
            ->assertSee('Grafik Penjualan');
    }

    public function test_old_cash_urls_redirect_to_reports_area(): void
    {
        $this->actingAs($this->owner)
            ->get('/cash')
            ->assertRedirect('/reports/cash');

        $this->actingAs($this->owner)
            ->get('/cash/transactions')
            ->assertRedirect('/reports/transactions');
    }

    public function test_legacy_redirect_preserves_query_string(): void
    {
        $this->actingAs($this->owner)
            ->get('/cash?kind=income&period=this_month')
            ->assertRedirect('/reports/cash?kind=income&period=this_month');

        $this->actingAs($this->owner)
            ->get('/cash/transactions?payment=qris')
            ->assertRedirect('/reports/transactions?payment=qris');
    }
}
