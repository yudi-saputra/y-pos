<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Perhitungan laporan (PRD §F / US-11).
 *
 * Rumus (PRD §7):
 * - Laba Kotor  = Penjualan (setelah diskon) − Σ(hpp × qty)
 * - Laba Bersih = Laba Kotor − Pengeluaran
 */
class ReportService
{
    /**
     * Ringkasan kartu statistik untuk rentang tanggal.
     *
     * @return array<string, float|int>
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $transactions = Transaction::query()
            ->whereDate('created_at', '>=', $from->format('Y-m-d'))
            ->whereDate('created_at', '<=', $to->format('Y-m-d'));

        $sales = (float) (clone $transactions)->sum('total');
        $trxCount = (clone $transactions)->count();

        // Modal terjual berbasis item (snapshot cost_price).
        $items = TransactionItem::query()
            ->whereHas('transaction', function ($q) use ($from, $to) {
                $q->whereDate('created_at', '>=', $from->format('Y-m-d'))
                    ->whereDate('created_at', '<=', $to->format('Y-m-d'));
            });

        $costSold = (float) (clone $items)->selectRaw('COALESCE(SUM(cost_price * qty), 0) as total')->value('total');
        $itemsSold = (int) (clone $items)->sum('qty');

        $expense = (float) Expense::query()
            ->whereDate('date', '>=', $from->format('Y-m-d'))
            ->whereDate('date', '<=', $to->format('Y-m-d'))
            ->sum('amount');

        $income = (float) Income::query()
            ->whereDate('date', '>=', $from->format('Y-m-d'))
            ->whereDate('date', '<=', $to->format('Y-m-d'))
            ->sum('amount');

        $receivableUnpaid = (float) Receivable::query()
            ->where('status', Receivable::STATUS_BELUM_LUNAS)
            ->sum('remaining');
        $receivableUnpaidCount = Receivable::query()
            ->where('status', Receivable::STATUS_BELUM_LUNAS)
            ->count();

        $grossProfit = $sales - $costSold;
        $netProfit = $grossProfit - $expense;

        return [
            'sales' => $sales,
            'transactions' => $trxCount,
            'receivable_unpaid' => $receivableUnpaid,
            'receivable_unpaid_count' => $receivableUnpaidCount,
            'average_per_trx' => $trxCount > 0 ? round($sales / $trxCount, 2) : 0,
            'cost_sold' => $costSold,
            'gross_profit' => $grossProfit,
            'expense' => $expense,
            'income' => $income,
            'items_sold' => $itemsSold,
            'total_cost' => $costSold,
            'net_profit' => $netProfit,
        ];
    }

    /**
     * Grafik penjualan harian (0 diisi untuk hari tanpa transaksi).
     *
     * @return array<int, array{date: string, label: string, total: float}>
     */
    public function salesByDay(Carbon $from, Carbon $to): array
    {
        $rows = Transaction::query()
            ->whereDate('created_at', '>=', $from->format('Y-m-d'))
            ->whereDate('created_at', '<=', $to->format('Y-m-d'))
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = [];
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $key = $cursor->format('Y-m-d');
            $days[] = [
                'date' => $key,
                'label' => $cursor->format('d/m'),
                'total' => (float) ($rows[$key] ?? 0),
            ];
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * Produk terlaris & paling tidak laku berdasarkan qty terjual.
     *
     * @return array{top: array<int, array<string, mixed>>, least: array<int, array<string, mixed>>, unsold: int}
     */
    public function productRanking(Carbon $from, Carbon $to, int $limit = 5): array
    {
        $rows = TransactionItem::query()
            ->whereHas('transaction', function ($q) use ($from, $to) {
                $q->whereDate('created_at', '>=', $from->format('Y-m-d'))
                    ->whereDate('created_at', '<=', $to->format('Y-m-d'));
            })
            ->selectRaw('product_name, SUM(qty) as qty, SUM(subtotal) as total')
            ->groupBy('product_name')
            ->orderByDesc('qty')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->product_name,
                'qty' => (int) $row->qty,
                'total' => (float) $row->total,
            ])
            ->all();

        // Produk aktif tanpa penjualan sama sekali adalah yang paling tidak laku.
        $unsold = Product::query()
            ->where('is_active', true)
            ->whereDate('created_at', '<=', $to->format('Y-m-d'))
            ->whereNotIn('id', TransactionItem::query()
                ->whereNotNull('product_id')
                ->whereHas('transaction', function ($q) use ($from, $to) {
                    $q->whereDate('created_at', '>=', $from->format('Y-m-d'))
                        ->whereDate('created_at', '<=', $to->format('Y-m-d'));
                })
                ->select('product_id'))
            ->orderBy('name')
            ->pluck('name')
            ->map(fn (string $name) => ['name' => $name, 'qty' => 0, 'total' => 0.0])
            ->all();

        return [
            'top' => array_slice($rows, 0, $limit),
            'least' => array_slice([...$unsold, ...array_reverse($rows)], 0, $limit),
            'unsold' => count($unsold),
        ];
    }

    /**
     * Breakdown metode pembayaran.
     *
     * @return array<int, array{method: string, count: int, total: float}>
     */
    public function paymentBreakdown(Carbon $from, Carbon $to): array
    {
        return Transaction::query()
            ->whereDate('created_at', '>=', $from->format('Y-m-d'))
            ->whereDate('created_at', '<=', $to->format('Y-m-d'))
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total) as total')
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'method' => (string) $row->payment_method,
                'count' => (int) $row->count,
                'total' => (float) $row->total,
            ])
            ->all();
    }

    /**
     * Produk aktif yang HPP-nya kosong (Produk Tanpa Modal).
     *
     * @return Collection<int, Product>
     */
    public function productsWithoutCost()
    {
        return Product::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('cost_price')->orWhere('cost_price', '<=', 0))
            ->orderBy('name')
            ->get();
    }

    /**
     * Produk stok menipis (0 < stok ≤ min_stock).
     *
     * @return Collection<int, Product>
     */
    public function lowStockProducts()
    {
        return Product::lowStock()->orderBy('stock')->get();
    }
}
