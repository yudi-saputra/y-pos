<?php

namespace App\Http\Controllers\Web;

use App\Exports\ReportExport;
use App\Exports\TransactionsExport;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Support\DateRange;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tab Transaksi + Tab Laporan (PRD §F / US-11): kartu statistik, grafik
 * penjualan, ranking produk, breakdown metode bayar, produk tanpa modal,
 * stok menipis, dan export XLSX / CSV / PDF.
 */
class ReportController extends Controller
{
    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
        'kasbon' => 'Kasbon',
        'lainnya' => 'Lainnya',
    ];

    /** Pilihan rentang grafik penjualan (jumlah hari => label). */
    public const CHART_RANGES = [7 => '7 Hr', 14 => '14 Hr', 30 => '1 Bln'];

    /** Filter status transaksi (PRD §F): Semua / Diedit / Dihapus. */
    public const STATUSES = [
        'all' => 'Semua Status',
        'edited' => 'Diedit',
        'deleted' => 'Dihapus',
    ];

    public function index(Request $request, ReportService $reports): View
    {
        [$from, $to] = DateRange::resolve($request);

        // Grafik punya rentang sendiri, berakhir di ujung periode terpilih (maksimal hari ini).
        $chartDays = $request->integer('chart');
        $chartDays = isset(self::CHART_RANGES[$chartDays]) ? $chartDays : 7;
        $chartTo = $to->copy()->min(Carbon::today())->startOfDay();
        $chartFrom = $chartTo->copy()->subDays($chartDays - 1);

        return view('reports.index', [
            'summary' => $reports->summary($from, $to),
            'salesByDay' => $reports->salesByDay($chartFrom, $chartTo),
            'chartDays' => $chartDays,
            'chartRanges' => self::CHART_RANGES,
            'ranking' => $reports->productRanking($from, $to),
            'paymentBreakdown' => $reports->paymentBreakdown($from, $to),
            'rangeFrom' => $from,
            'rangeTo' => $to,
            'productsWithoutCost' => $reports->productsWithoutCost(),
            'lowStockProducts' => $reports->lowStockProducts(),
            'periodLabel' => DateRange::label($request),
            ...$this->filters($request),
        ]);
    }

    /** Tab Transaksi: daftar transaksi sesuai filter periode + status + metode bayar. */
    public function transactions(Request $request): View
    {
        [$from, $to] = DateRange::resolve($request);
        $user = $request->user();
        $search = $request->string('q')->trim()->toString();
        $query = $this->transactionQuery($request, $from, $to);

        // Ringkasan & total per hari dihitung dari seluruh hasil filter, bukan hanya halaman aktif.
        $summary = (clone $query)->toBase()
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'kasbon' THEN total ELSE 0 END), 0) as kasbon")
            ->first();

        $dailyTotals = (clone $query)->toBase()
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        return view('reports.transactions', [
            'transactions' => $query->withSum('items', 'qty')->orderByDesc('created_at')->paginate(30)->withQueryString(),
            'summary' => $summary,
            'dailyTotals' => $dailyTotals,
            'search' => $search,
            'rangeFrom' => $from,
            'rangeTo' => $to,
            'periodLabel' => DateRange::label($request),
            'isOwner' => $user->isOwner(),
            ...$this->filters($request),
        ]);
    }

    /**
     * Transaksi sesuai filter tab Transaksi; dipakai daftar di layar dan export.
     *
     * @return Builder<Transaction>
     */
    private function transactionQuery(Request $request, Carbon $from, Carbon $to): Builder
    {
        $user = $request->user();
        $payment = (string) $request->string('payment', 'all');
        $status = (string) $request->string('status', 'all');
        $search = $request->string('q')->trim()->toString();

        $query = Transaction::query()
            ->with(['kasir:id,name', 'customer:id,name'])
            ->when($user->isKasir(), fn ($q) => $q->where('kasir_id', $user->id))
            ->whereDate('created_at', '>=', $from->format('Y-m-d'))
            ->whereDate('created_at', '<=', $to->format('Y-m-d'))
            ->when($payment !== 'all', fn ($q) => $q->where('payment_method', $payment))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('invoice_no', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->whereLike('name', "%{$search}%"))));

        // "Dihapus" = transaksi soft-deleted, jadi butuh withTrashed.
        // Kasir hanya melihat riwayat normal miliknya (tanpa transaksi dihapus/diedit).
        if ($user->isKasir()) {
            $query->whereNull('deleted_at');
        } elseif ($status === 'deleted') {
            $query->onlyTrashed();
        } elseif ($status === 'edited') {
            $query->whereNotNull('edited_at');
        } else {
            $query->whereNull('deleted_at');
        }

        return $query;
    }

    /** Export daftar transaksi: /reports/export/{format}?scope=transactions. */
    private function exportTransactions(Request $request, string $format): BinaryFileResponse|StreamedResponse|View
    {
        [$from, $to] = DateRange::resolve($request);
        $payment = (string) $request->string('payment', 'all');
        $status = (string) $request->string('status', 'all');
        $search = $request->string('q')->trim()->toString();

        $rows = $this->transactionQuery($request, $from, $to)
            ->withSum('items', 'qty')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Transaction $trx) => [
                $trx->created_at->format('d/m/Y'),
                $trx->created_at->format('H:i'),
                $trx->invoice_no,
                $trx->customer?->name ?? 'Pelanggan umum',
                $trx->kasir?->name ?? '-',
                (int) $trx->items_sum_qty,
                (self::PAYMENT_METHODS[$trx->payment_method] ?? $trx->payment_method)
                    .($trx->notes ? " ({$trx->notes})" : ''),
                $trx->deleted_at ? 'Dihapus' : ($trx->edited_at ? 'Diedit' : '-'),
                (float) $trx->total,
            ])
            ->all();

        $filterLabel = implode(', ', array_filter([
            self::STATUSES[$status] ?? self::STATUSES['all'],
            self::PAYMENT_METHODS[$payment] ?? 'Semua Pembayaran',
            $search !== '' ? 'Cari "'.$search.'"' : null,
        ]));

        if ($format === 'pdf') {
            return view('reports.pdf-transactions', [
                'rows' => $rows,
                'periodLabel' => DateRange::label($request),
                'filterLabel' => $filterLabel,
            ]);
        }

        $export = new TransactionsExport(DateRange::label($request), $filterLabel, $rows);
        $filename = str_replace('laporan-', 'transaksi-', $this->exportFilename($request, $format));

        return $format === 'csv'
            ? $this->streamCsv($export->array(), $filename)
            : Excel::download($export, $filename);
    }

    /** Export terpadu: /reports/export/{format} (xlsx|csv|pdf) — PRD §F / API spec §10. */
    public function export(Request $request, ReportService $reports, string $format): BinaryFileResponse|StreamedResponse|View
    {
        if ($request->string('scope')->toString() === 'transactions') {
            return $this->exportTransactions($request, $format);
        }

        return match ($format) {
            'csv' => $this->exportCsv($request, $reports),
            'pdf' => $this->exportPdf($request, $reports),
            default => $this->exportXlsx($request, $reports),
        };
    }

    /** Export XLSX (spreadsheet). */
    public function exportXlsx(Request $request, ReportService $reports): BinaryFileResponse
    {
        [$from, $to] = DateRange::resolve($request);

        return Excel::download(
            $this->exportPayload($request, $reports, $from, $to),
            $this->exportFilename($request, 'xlsx'),
        );
    }

    /** Export CSV (stream). */
    public function exportCsv(Request $request, ReportService $reports): StreamedResponse
    {
        [$from, $to] = DateRange::resolve($request);
        $export = $this->exportPayload($request, $reports, $from, $to);

        return $this->streamCsv($export->array(), $this->exportFilename($request, 'csv'));
    }

    /**
     * @param  array<int, array<int, string|int|float>>  $rows
     */
    private function streamCsv(array $rows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export PDF: halaman cetak siap "Simpan sebagai PDF" (tanpa dompdf —
     * CLAUDE.md melarang dependensi/aset eksternal).
     */
    public function exportPdf(Request $request, ReportService $reports): View
    {
        [$from, $to] = DateRange::resolve($request);

        return view('reports.pdf', [
            'summary' => $reports->summary($from, $to),
            'ranking' => $reports->productRanking($from, $to),
            'paymentBreakdown' => $reports->paymentBreakdown($from, $to),
            'periodLabel' => DateRange::label($request),
            'paymentMethods' => self::PAYMENT_METHODS,
            'generatedAt' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'period' => (string) $request->string('period', 'today'),
            'from' => (string) $request->string('from'),
            'to' => (string) $request->string('to'),
            'presets' => DateRange::PRESETS,
            'payment' => (string) $request->string('payment', 'all'),
            'paymentMethods' => self::PAYMENT_METHODS,
            'status' => (string) $request->string('status', 'all'),
            'statuses' => self::STATUSES,
        ];
    }

    private function exportPayload(Request $request, ReportService $reports, Carbon $from, Carbon $to): ReportExport
    {
        $summary = $reports->summary($from, $to);
        $ranking = $reports->productRanking($from, $to);

        return new ReportExport(
            DateRange::label($request),
            [
                ['Penjualan', $summary['sales']],
                ['Transaksi', $summary['transactions']],
                ['Kasbon (belum lunas)', $summary['receivable_unpaid']],
                ['Rata-rata/Trx', $summary['average_per_trx']],
                ['Modal Terjual', $summary['cost_sold']],
                ['Laba Kotor', $summary['gross_profit']],
                ['Pengeluaran', $summary['expense']],
                ['Pemasukan Kas', $summary['income']],
                ['Laba Bersih', $summary['net_profit']],
            ],
            array_map(fn ($row) => [
                self::PAYMENT_METHODS[$row['method']] ?? $row['method'],
                $row['count'],
                $row['total'],
            ], $reports->paymentBreakdown($from, $to)),
            array_map(fn ($row) => [$row['name'], $row['qty'], $row['total']], $ranking['top']),
        );
    }

    private function exportFilename(Request $request, string $extension): string
    {
        $label = str_replace(['/', '–', ' '], ['-', '-', ''], DateRange::label($request));

        return 'laporan-'.strtolower($label).'-'.now()->format('Ymd-His').'.'.$extension;
    }
}
