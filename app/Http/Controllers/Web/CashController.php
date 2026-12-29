<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Income;
use App\Support\DateRange;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tab Kas (PRD §E): Pengeluaran + Pemasukan manual, dengan filter periode.
 * Hanya owner (CLAUDE.md — RBAC).
 */
class CashController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = DateRange::resolve($request);
        $kind = $request->string('kind')->toString() === 'income' ? 'income' : 'expense';

        $expenses = Expense::query()
            ->whereDate('date', '>=', $from->format('Y-m-d'))
            ->whereDate('date', '<=', $to->format('Y-m-d'))
            ->with('creator:id,name')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $incomes = Income::query()
            ->whereDate('date', '>=', $from->format('Y-m-d'))
            ->whereDate('date', '<=', $to->format('Y-m-d'))
            ->with('creator:id,name')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return view('cash.index', [
            'kind' => $kind,
            'expenses' => $expenses,
            'incomes' => $incomes,
            'totalExpense' => (float) $expenses->sum('amount'),
            'totalIncome' => (float) $incomes->sum('amount'),
            'periodLabel' => DateRange::label($request),
            'rangeFrom' => $from,
            'rangeTo' => $to,
            'period' => (string) $request->string('period', 'today'),
            'from' => (string) $request->string('from'),
            'to' => (string) $request->string('to'),
            'presets' => DateRange::PRESETS,
            'expenseCategories' => Expense::CATEGORIES,
            'incomeCategories' => Income::CATEGORIES,
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'category' => ['required', 'in:'.implode(',', Expense::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'date.required' => 'Tanggal wajib diisi.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'amount.min' => 'Jumlah minimal Rp1.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.in' => 'Kategori tidak dikenal.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        Expense::create([
            'date' => $data['date'],
            'amount' => $data['amount'],
            'category' => $data['category'],
            'description' => $data['description'] ?? '-',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('reports.cash', $this->periodShowing($data['date']))->with('status', 'Pengeluaran berhasil disimpan.');
    }

    public function storeIncome(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'category' => ['required', 'in:'.implode(',', Income::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'date.required' => 'Tanggal wajib diisi.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'amount.min' => 'Jumlah minimal Rp1.',
            'category.required' => 'Kategori wajib dipilih.',
            'category.in' => 'Kategori tidak dikenal.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        Income::create([
            'date' => $data['date'],
            'amount' => $data['amount'],
            'category' => $data['category'],
            'description' => $data['description'] ?? '-',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('reports.cash', ['kind' => 'income'] + $this->periodShowing($data['date']))->with('status', 'Pemasukan berhasil disimpan.');
    }

    public function destroyExpense(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('reports.cash')->with('status', 'Pengeluaran berhasil dihapus.');
    }

    public function destroyIncome(Income $income): RedirectResponse
    {
        $income->delete();

        return redirect()->route('reports.cash', ['kind' => 'income'])->with('status', 'Pemasukan berhasil dihapus.');
    }

    /**
     * Filter periode yang memuat tanggal catatan baru, agar catatan bertanggal
     * mundur tidak "hilang" setelah disimpan.
     *
     * @return array<string, string>
     */
    private function periodShowing(string $date): array
    {
        $day = Carbon::parse($date);

        if ($day->isToday()) {
            return [];
        }

        if ($day->isSameMonth(now(), true)) {
            return ['period' => 'this_month'];
        }

        return ['period' => 'custom', 'from' => $day->format('Y-m-d'), 'to' => $day->format('Y-m-d')];
    }
}
