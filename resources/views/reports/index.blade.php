@extends('layouts.app')

@section('title', 'Penjualan')
@section('activeTab', 'laporan')
@section('back', route('pos.index'))
@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-11 items-center gap-1.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm font-semibold text-[var(--color-primary-700)]" data-report-export-open>
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
        Export
    </button>
@endsection

@section('content')
    @php
        $rp = fn ($value) => ((float) $value < 0 ? '−' : '').'Rp'.number_format(abs((float) $value), 0, ',', '.');
        $angka = fn ($value) => number_format((float) $value, 0, ',', '.');
        $ringkas = fn ($value) => match (true) {
            $value >= 1_000_000_000 => 'Rp'.str_replace(',0', '', number_format($value / 1_000_000_000, 1, ',', '.')).' M',
            $value >= 1_000_000 => 'Rp'.str_replace(',0', '', number_format($value / 1_000_000, 1, ',', '.')).' jt',
            $value >= 1_000 => 'Rp'.number_format($value / 1_000, 0, ',', '.').' rb',
            default => 'Rp'.number_format($value, 0, ',', '.'),
        };
        $tanggal = fn ($date) => $date->copy()->locale('id')->translatedFormat('d M Y');
        $rangeText = $rangeFrom->isSameDay($rangeTo) ? $tanggal($rangeFrom) : $tanggal($rangeFrom).' – '.$tanggal($rangeTo);

        $periodQuery = array_filter([
            'period' => $period,
            'from' => $period === 'custom' ? $from : null,
            'to' => $period === 'custom' ? $to : null,
        ]);
        $chartQuery = $chartDays === 7 ? [] : ['chart' => $chartDays];
        $url = fn (array $override) => route('reports.index', array_filter(array_merge($periodQuery, $chartQuery, $override), fn ($value) => $value !== null));

        $card = 'rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)]';
        $loss = $summary['net_profit'] < 0;
    @endphp

    @include('cash.partials.tabs', ['active' => 'laporan'])
    @include('reports.partials.period-chips')

    {{-- Angka utama --}}
    <section class="{{ $card }} mt-3" aria-label="Ringkasan penjualan">
        <h2 class="text-xs font-medium text-[var(--color-text-muted)]">Penjualan</h2>
        <p class="mt-0.5 text-3xl font-bold tabular-nums">{{ $rp($summary['sales']) }}</p>
        <p class="mt-1 text-xs text-[var(--color-text-muted)]">{{ $rangeText }}</p>

        <dl class="mt-3 grid grid-cols-3 gap-2 border-t border-[var(--color-border)] pt-3">
            @foreach ([
                'Transaksi' => $angka($summary['transactions']),
                'Rata-rata/Trx' => $rp($summary['average_per_trx']),
                'Item Terjual' => $angka($summary['items_sold']),
            ] as $label => $value)
                <div class="min-w-0">
                    <dt class="text-xs text-[var(--color-text-muted)]">{{ $label }}</dt>
                    <dd class="truncate text-sm font-bold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Alur laba: dibaca dari atas ke bawah --}}
    <section class="{{ $card }} mt-3">
        <h2 class="text-sm font-semibold">Perhitungan Laba</h2>
        <dl class="mt-3 flex flex-col gap-2 text-sm tabular-nums">
            <div class="flex justify-between gap-3">
                <dt>Penjualan</dt>
                <dd class="font-semibold">{{ $rp($summary['sales']) }}</dd>
            </div>
            <div class="flex justify-between gap-3 text-[var(--color-text-muted)]">
                <dt>Modal Terjual <span class="text-xs">(HPP)</span></dt>
                <dd>− {{ $rp($summary['cost_sold']) }}</dd>
            </div>
            <div class="flex justify-between gap-3 border-t border-[var(--color-border)] pt-2 font-semibold">
                <dt>Laba Kotor</dt>
                <dd>{{ $rp($summary['gross_profit']) }}</dd>
            </div>
            <div class="flex justify-between gap-3 text-[var(--color-text-muted)]">
                <dt>Pengeluaran</dt>
                <dd>− {{ $rp($summary['expense']) }}</dd>
            </div>
            <div class="-mx-2 flex items-center justify-between gap-3 rounded-[var(--radius-md)] px-2 py-2.5 {{ $loss ? 'bg-[var(--color-danger-bg)] text-[#991B1B]' : 'bg-[var(--color-success-bg)] text-[#166534]' }}">
                <dt class="font-semibold">Laba Bersih{{ $loss ? ' (rugi)' : '' }}</dt>
                <dd class="text-lg font-bold">{{ $rp($summary['net_profit']) }}</dd>
            </div>
        </dl>
        @if ($productsWithoutCost->isNotEmpty())
            <a href="#tanpa-modal" class="mt-2 flex min-h-11 items-center rounded-[var(--radius-sm)] bg-[var(--color-warning-bg)] px-3 py-2 text-xs font-medium text-[#92400E]">
                {{ $productsWithoutCost->count() }} produk belum punya modal, jadi laba bisa tampak lebih besar. Lihat &rsaquo;
            </a>
        @endif
    </section>

    {{-- Kas & piutang --}}
    <section class="{{ $card }} mt-3 !py-1">
        <ul class="divide-y divide-[var(--color-border)]">
            @foreach ([
                ['Kasbon', $summary['receivable_unpaid_count'].' belum lunas · semua periode', $summary['receivable_unpaid'], route('receivables.index')],
                ['Pemasukan Kas', 'Catatan manual, tidak masuk laba', $summary['income'], route('reports.cash', ['kind' => 'income'] + $periodQuery)],
            ] as [$label, $hint, $value, $link])
                <li>
                    <{{ $link ? 'a href='.e($link) : 'div' }} class="flex min-h-14 items-center justify-between gap-3 py-2">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium">{{ $label }}</span>
                            <span class="block text-xs text-[var(--color-text-muted)]">{{ $hint }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2 text-sm font-bold tabular-nums">
                            {{ $rp($value) }}
                            <span class="w-2 text-[var(--color-text-muted)]" aria-hidden="true">{{ $link ? '›' : '' }}</span>
                        </span>
                    </{{ $link ? 'a' : 'div' }}>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Grafik Penjualan --}}
    @php
        $points = array_map(fn ($day) => [
            'label' => $day['label'],
            'title' => \Carbon\Carbon::parse($day['date'])->locale('id')->translatedFormat('D, d M Y'),
            'total' => $day['total'],
        ], $salesByDay);
        $chartRangeText = $tanggal(\Carbon\Carbon::parse($salesByDay[0]['date'])).' – '.$tanggal(\Carbon\Carbon::parse($salesByDay[count($salesByDay) - 1]['date']));
        $max = max(array_column($points, 'total') ?: [0]);
        $peak = $max > 0 ? collect($points)->firstWhere('total', $max) : null;
        $step = max(1, (int) ceil(count($points) / 7));
    @endphp
    <section id="grafik" class="{{ $card }} mt-3 scroll-mt-16" data-chart>
        <h2 class="text-sm font-semibold">Grafik Penjualan</h2>
        <p class="text-xs text-[var(--color-text-muted)]">{{ $chartRangeText }}</p>

        <nav class="mt-3 grid grid-cols-3 gap-1 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-1" aria-label="Rentang grafik">
            @foreach ($chartRanges as $days => $label)
                <a href="{{ $url(['chart' => $days === 7 ? null : $days]) }}#grafik" @class([
                    'flex min-h-11 items-center justify-center rounded-[var(--radius-sm)] text-[13px] font-semibold',
                    'bg-[var(--color-primary-600)] text-white' => $chartDays === $days,
                    'text-[var(--color-text-muted)]' => $chartDays !== $days,
                ]) @if ($chartDays === $days) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($peak)
            <p class="mt-2 text-xs text-[var(--color-text-muted)]" aria-live="polite">
                <span data-chart-title>Tertinggi: {{ $peak['title'] }}</span>
                <span class="block text-base font-bold tabular-nums text-[var(--color-text)]" data-chart-value>{{ $rp($peak['total']) }}</span>
            </p>

            <p class="mt-3 border-b border-dashed border-[var(--color-border)] pb-0.5 text-[11px] tabular-nums text-[var(--color-text-muted)]">{{ $ringkas($max) }}</p>
            <div class="flex h-32 touch-pan-y items-stretch gap-0.5 border-b border-[var(--color-border)]" data-chart-plot>
                @foreach ($points as $point)
                    <button type="button" class="group flex min-w-0 flex-1 items-end justify-center outline-none" data-chart-bar data-title="{{ $point['title'] }}" data-value="{{ $rp($point['total']) }}" aria-label="{{ $point['title'] }}: {{ $rp($point['total']) }}">
                        <span class="block w-full max-w-6 rounded-t-[4px] bg-[var(--color-primary-500)] group-focus-visible:bg-[var(--color-primary-700)] group-data-[active]:bg-[var(--color-primary-700)]" style="height: {{ $point['total'] > 0 ? max(2, round($point['total'] / $max * 100, 1)) : 0 }}%"></span>
                    </button>
                @endforeach
            </div>
            <div class="mt-1 flex gap-0.5 text-[11px] tabular-nums text-[var(--color-text-muted)]" aria-hidden="true">
                @foreach ($points as $i => $point)
                    <span class="min-w-0 flex-1 whitespace-nowrap">{{ $i % $step === 0 && $i <= count($points) - $step ? $point['label'] : '' }}</span>
                @endforeach
            </div>

            <details class="mt-2 text-xs">
                <summary class="flex min-h-11 cursor-pointer items-center font-semibold text-[var(--color-primary-700)]">Lihat angka</summary>
                <table class="w-full tabular-nums">
                    <thead class="sr-only"><tr><th>Waktu</th><th>Penjualan</th></tr></thead>
                    <tbody class="divide-y divide-[var(--color-border)]">
                        @foreach ($points as $point)
                            @continue($point['total'] <= 0)
                            <tr><td class="py-1.5">{{ $point['title'] }}</td><td class="py-1.5 text-right font-semibold">{{ $rp($point['total']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @else
            <x-empty-state class="mt-3" icon="chart" title="Belum ada penjualan pada rentang ini." compact />
        @endif
    </section>

    {{-- Metode Pembayaran: tiap baris membuka transaksinya --}}
    <section class="{{ $card }} mt-3">
        <h2 class="text-sm font-semibold">Metode Pembayaran</h2>

        @if (empty($paymentBreakdown))
            <x-empty-state class="mt-3" icon="wallet" title="Belum ada transaksi pada periode ini." compact />
        @else
            @php $paymentTotal = array_sum(array_column($paymentBreakdown, 'total')) ?: 1; @endphp
            <ul class="mt-1 flex flex-col">
                @foreach ($paymentBreakdown as $row)
                    @php $share = round($row['total'] / $paymentTotal * 100); @endphp
                    <li>
                        <a href="{{ route('reports.transactions', ['payment' => $row['method']] + $periodQuery) }}" class="block py-2">
                            <span class="flex items-baseline justify-between gap-2 text-sm">
                                <span class="font-medium">{{ $paymentMethods[$row['method']] ?? ucfirst($row['method']) }} <span class="text-xs font-normal text-[var(--color-text-muted)]">{{ $row['count'] }} trx · {{ $share }}%</span></span>
                                <span class="font-semibold tabular-nums">{{ $rp($row['total']) }} <span class="text-[var(--color-text-muted)]" aria-hidden="true">›</span></span>
                            </span>
                            <span class="mt-1.5 block h-2 overflow-hidden rounded-[var(--radius-pill)] bg-[var(--color-primary-50)]">
                                <span class="block h-full rounded-[var(--radius-pill)] bg-[var(--color-primary-500)]" style="width: {{ max(2, $share) }}%"></span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Ranking Produk --}}
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        @foreach (['Produk Terlaris' => $ranking['top'], 'Produk Paling Tidak Laku' => $ranking['least']] as $title => $rows)
            <section class="{{ $card }}">
                <h2 class="text-sm font-semibold">{{ $title }}</h2>
                @if (empty($rows))
                    <x-empty-state class="mt-3" icon="chart" title="Belum ada data penjualan." compact />
                @else
                    <ol class="mt-1 divide-y divide-[var(--color-border)]">
                        @foreach ($rows as $i => $row)
                            <li class="flex items-start gap-3 py-2 text-sm">
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-xs font-bold text-[var(--color-primary-700)]">{{ $i + 1 }}</span>
                                <span class="min-w-0 flex-1 break-words">{{ $row['name'] }}</span>
                                <span class="shrink-0 text-right tabular-nums">
                                    @if ($row['qty'] === 0)
                                        <span class="block text-xs font-semibold text-[var(--color-text-muted)]">Belum terjual</span>
                                    @else
                                    <span class="block font-semibold">{{ $angka($row['qty']) }} pcs</span>
                                    <span class="block text-xs text-[var(--color-text-muted)]">{{ $rp($row['total']) }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($title === 'Produk Paling Tidak Laku' && $ranking['unsold'] > count($rows))
                        <p class="mt-2 text-xs text-[var(--color-text-muted)]">+{{ $ranking['unsold'] - count($rows) }} produk lain juga belum terjual</p>
                    @endif
                @endif
            </section>
        @endforeach
    </div>

    {{-- Perlu tindakan --}}
    <section class="{{ $card }} mt-3">
        <h2 class="text-sm font-semibold">Stok Menipis</h2>
        @if ($lowStockProducts->isEmpty())
            <x-empty-state class="mt-3" icon="check" title="Tidak ada produk yang stoknya menipis." compact />
        @else
            <ul class="mt-1 divide-y divide-[var(--color-border)]">
                @foreach ($lowStockProducts->take(10) as $product)
                    <li class="flex min-h-11 items-center justify-between gap-2 text-sm">
                        <span class="truncate">{{ $product->name }}</span>
                        <span class="shrink-0 rounded-[var(--radius-pill)] bg-[var(--color-warning-bg)] px-2 py-0.5 text-xs font-semibold text-[#92400E]">{{ $product->stock }} tersisa</span>
                    </li>
                @endforeach
            </ul>
            @if ($lowStockProducts->count() > 10)
                <p class="mt-2 text-xs text-[var(--color-text-muted)]">+{{ $lowStockProducts->count() - 10 }} produk lainnya</p>
            @endif
        @endif
    </section>

    <section id="tanpa-modal" class="{{ $card }} mt-3 scroll-mt-16">
        <h2 class="text-sm font-semibold">Produk Tanpa Modal</h2>
        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Produk aktif dengan HPP kosong atau 0.</p>
        @if ($productsWithoutCost->isEmpty())
            <x-empty-state class="mt-3" icon="check" title="Semua produk sudah memiliki HPP." compact />
        @else
            <ul class="mt-1 divide-y divide-[var(--color-border)]">
                @foreach ($productsWithoutCost->take(10) as $product)
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <span class="truncate">{{ $product->name }}</span>
                        <a href="{{ route('products.index') }}" class="inline-flex min-h-11 shrink-0 items-center px-2 font-semibold text-[var(--color-primary-700)]">Perbaiki</a>
                    </li>
                @endforeach
            </ul>
            @if ($productsWithoutCost->count() > 10)
                <p class="mt-2 text-xs text-[var(--color-text-muted)]">+{{ $productsWithoutCost->count() - 10 }} produk lainnya</p>
            @endif
        @endif
    </section>

    @include('reports.partials.filter-sheet', ['action' => route('reports.index'), 'showPayment' => false, 'hidden' => $chartQuery])
    @include('reports.partials.export-sheet')
@endsection
