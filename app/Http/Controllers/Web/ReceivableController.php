<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Receivable;
use App\Models\ReceivablePayment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Kelola Piutang (Kasbon) — PRD §E & US-09.
 * Daftar piutang belum lunas + pelunasan penuh/sebagian.
 */
class ReceivableController extends Controller
{
    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
        'lainnya' => 'Lainnya',
    ];

    /** @var array<string, string> */
    public const PERIODS = [
        'today' => 'Hari Ini',
        '7d' => '7 Hari Terakhir',
        '30d' => '30 Hari Terakhir',
        'this_month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
        'this_year' => 'Tahun Ini',
        'all' => 'Semua',
        'custom' => 'Pilih Tanggal',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $period = (string) $request->string('period', '30d');

        [$from, $to] = $this->periodRange($period, $request);

        $receivables = Receivable::query()
            ->with(['transaction:id,invoice_no,created_at,notes', 'customer:id,name,phone', 'payments'])
            ->where('status', Receivable::STATUS_BELUM_LUNAS)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $term = '%'.mb_strtolower($search).'%';
                    $q->whereRaw('LOWER(customer_name) LIKE ?', [$term])
                        ->orWhereHas('customer', fn ($c) => $c->whereRaw('LOWER(phone) LIKE ?', [$term]));
                });
            })
            ->when($from && $to, function ($query) use ($from, $to) {
                $query->whereDate('created_at', '>=', $from->format('Y-m-d'))
                    ->whereDate('created_at', '<=', $to->format('Y-m-d'));
            })
            ->orderByDesc('created_at')
            ->get()
            // Yang lewat tempo di atas, paling lama menunggak lebih dulu; sisanya tetap terbaru dulu.
            ->sortBy(fn (Receivable $r) => $r->due_date?->lt(today()) ? $r->due_date->timestamp : PHP_INT_MAX)
            ->values();

        return view('receivables.index', [
            'receivables' => $receivables,
            'search' => $search,
            'period' => $period,
            'periodLabel' => $this->periodLabel($period, $request),
            'from' => (string) $request->string('from'),
            'to' => (string) $request->string('to'),
            'stats' => [
                'total' => (float) $receivables->sum('remaining'),
                'transactions' => $receivables->count(),
                'customers' => $receivables->pluck('customer_id')->filter()->unique()->count(),
            ],
            'paymentMethods' => self::PAYMENT_METHODS,
            'periods' => self::PERIODS,
        ]);
    }

    /** Catat pelunasan (penuh atau sebagian). */
    public function pay(Request $request, Receivable $receivable): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'method' => ['required', 'in:'.implode(',', array_keys(self::PAYMENT_METHODS))],
            'paid_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Jumlah pembayaran wajib diisi.',
            'amount.numeric' => 'Jumlah pembayaran harus berupa angka.',
            'amount.min' => 'Jumlah pembayaran minimal Rp1.',
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'method.in' => 'Metode pembayaran tidak dikenal.',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $amount = (float) $data['amount'];
        $remaining = (float) $receivable->remaining;

        if ($receivable->status === Receivable::STATUS_LUNAS) {
            return back()->withErrors(['amount' => 'Piutang ini sudah lunas.']);
        }

        if ($amount > $remaining + 0.001) {
            return back()->withErrors(['amount' => 'Jumlah pembayaran melebihi sisa piutang (Rp'.number_format($remaining, 0, ',', '.').').'])->withInput();
        }

        DB::transaction(function () use ($receivable, $amount, $data, $remaining) {
            ReceivablePayment::create([
                'receivable_id' => $receivable->id,
                'amount' => $amount,
                'paid_at' => $data['paid_at'],
                'method' => $data['method'],
                'note' => $data['note'] ?? null,
            ]);

            $paid = (float) $receivable->paid_amount + $amount;
            $newRemaining = round($remaining - $amount, 2);

            $receivable->update([
                'paid_amount' => $paid,
                'remaining' => max(0, $newRemaining),
                'status' => $newRemaining <= 0.005 ? Receivable::STATUS_LUNAS : Receivable::STATUS_BELUM_LUNAS,
            ]);
        });

        return redirect()->route('receivables.index')->with('status', 'Pembayaran piutang berhasil dicatat.');
    }

    /**
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    private function periodRange(string $period, Request $request): array
    {
        $now = Carbon::today();

        return match ($period) {
            'today' => [$now->copy(), $now->copy()],
            '7d' => [$now->copy()->subDays(6), $now->copy()],
            '30d' => [$now->copy()->subDays(29), $now->copy()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'all' => [null, null],
            'custom' => [
                $request->string('from')->toString() !== '' ? Carbon::parse($request->string('from')->toString()) : null,
                $request->string('to')->toString() !== '' ? Carbon::parse($request->string('to')->toString()) : null,
            ],
            default => [$now->copy()->subDays(29), $now->copy()],
        };
    }

    private function periodLabel(string $period, Request $request): string
    {
        if ($period === 'custom') {
            $from = $request->string('from')->toString();
            $to = $request->string('to')->toString();

            return $from && $to
                ? Carbon::parse($from)->format('d/m/Y').' – '.Carbon::parse($to)->format('d/m/Y')
                : self::PERIODS['custom'];
        }

        return self::PERIODS[$period] ?? self::PERIODS['30d'];
    }
}
