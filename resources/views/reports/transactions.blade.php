@extends('layouts.app')

@section('title', $isOwner ? 'Transaksi' : 'Riwayat Transaksi')
@section('activeTab', 'laporan')
@section('back', route('pos.index'))
@section('hide_header_extras', '1')
@if ($isOwner)
    @section('header_actions')
        <button type="button" class="inline-flex h-11 items-center gap-1.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm font-semibold text-[var(--color-primary-700)]" data-report-export-open>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
            Export
        </button>
    @endsection
@endif

@section('content')
    @php
        $rp = fn ($value) => 'Rp'.number_format((float) $value, 0, ',', '.');
        $tanggal = fn ($date, $format) => $date->copy()->locale('id')->translatedFormat($format);

        $showStatus = $isOwner && $status !== 'all';
        $showPayment = $payment !== 'all';
        $isFiltered = $search !== '' || $showStatus || $showPayment;
        $sheetCount = (int) $showStatus + (int) $showPayment;

        // Query aktif; link cukup menimpa/menghapus key yang berubah.
        $params = array_filter([
            'period' => $period,
            'from' => $period === 'custom' ? $from : null,
            'to' => $period === 'custom' ? $to : null,
            'status' => $showStatus ? $status : null,
            'payment' => $showPayment ? $payment : null,
            'q' => $search,
        ], fn ($value) => $value !== null && $value !== '');
        $url = fn (array $override) => route('reports.transactions', array_filter(array_merge($params, $override), fn ($value) => $value !== null));

        $rangeText = $rangeFrom->isSameDay($rangeTo)
            ? $tanggal($rangeFrom, 'd M Y')
            : $tanggal($rangeFrom, 'd M Y').' – '.$tanggal($rangeTo, 'd M Y');

        $chip = 'inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-[var(--radius-pill)] border px-3 text-[13px] font-medium';
        $chipOn = 'border-[var(--color-primary-600)] bg-[var(--color-primary-600)] text-white';
        $chipOff = 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]';
    @endphp

    @if ($isOwner)
        @include('cash.partials.tabs', ['active' => 'transaksi'])
    @endif

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('reports.transactions') }}" role="search" class="relative">
        @foreach (\Illuminate\Support\Arr::except($params, 'q') as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[var(--color-text-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="{{ $search }}" enterkeyhint="search" aria-label="Cari transaksi" placeholder="Cari no. invoice atau pelanggan"
            class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-11 pr-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-[3px] focus:ring-[var(--color-primary-200)]">
    </form>

    <div class="mt-3">
        @include('reports.partials.period-chips')
    </div>

    {{-- Filter tambahan yang aktif, bisa dilepas satu per satu --}}
    @if ($showStatus || $showPayment)
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach (array_filter(['status' => $showStatus ? ($statuses[$status] ?? $status) : null, 'payment' => $showPayment ? ($paymentMethods[$payment] ?? $payment) : null]) as $key => $label)
                <a href="{{ $url([$key => null]) }}" class="{{ $chip }} border-[var(--color-primary-200)] bg-[var(--color-primary-50)] text-[var(--color-primary-700)]" aria-label="Hapus filter {{ $label }}">
                    {{ $label }}
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Ringkasan hasil filter --}}
    <section class="mt-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)]" aria-label="Ringkasan">
        <p class="text-xs font-medium text-[var(--color-text-muted)]">{{ $status === 'deleted' && $isOwner ? 'Nilai transaksi dihapus' : 'Total transaksi' }}</p>
        <p class="mt-0.5 text-lg font-bold tabular-nums tabular-nums">{{ $rp($summary->total) }}</p>
        <p class="mt-1 text-xs text-[var(--color-text-muted)]">{{ $rangeText }} &middot; {{ $showPayment ? ($paymentMethods[$payment] ?? $payment) : 'Semua Pembayaran' }}</p>

        <dl class="mt-3 grid grid-cols-3 gap-2 border-t border-[var(--color-border)] pt-3">
            @foreach ([
                'Transaksi' => number_format((int) $summary->count, 0, ',', '.'),
                'Rata-rata' => $rp($summary->count > 0 ? $summary->total / $summary->count : 0),
                'Kasbon' => $rp($summary->kasbon),
            ] as $label => $value)
                <div class="min-w-0">
                    <dt class="text-xs text-[var(--color-text-muted)]">{{ $label }}</dt>
                    <dd class="truncate text-sm font-bold tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    @if ($transactions->isEmpty())
        <x-empty-state class="mt-3" :icon="$isFiltered ? 'search' : 'receipt'" title="Tidak ada transaksi" :text="$isFiltered ? 'Tidak ada yang cocok dengan pencarian atau filter ini' : 'Belum ada transaksi pada periode yang dipilih'">
            @if ($isFiltered)
                <a href="{{ route('reports.transactions', ['period' => $period, 'from' => $from ?: null, 'to' => $to ?: null]) }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-50)] text-[var(--color-primary-700)]">Hapus pencarian &amp; filter</a>
            @else
                <a href="{{ route('pos.index') }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-600)] text-white">Ke Menu Kasir</a>
            @endif
        </x-empty-state>
    @else
        {{-- Daftar dikelompokkan per tanggal --}}
        @foreach ($transactions->getCollection()->groupBy(fn ($trx) => $trx->created_at->format('Y-m-d')) as $day => $rows)
            @php $date = $rows->first()->created_at; @endphp
            <section class="mt-5">
                <div class="mb-2 flex items-baseline justify-between gap-3 px-1">
                    <h2 class="text-[13px] font-semibold">
                        {{ $date->isToday() ? 'Hari ini' : ($date->isYesterday() ? 'Kemarin' : $tanggal($date, 'l')) }}
                        <span class="font-normal text-[var(--color-text-muted)]">&middot; {{ $tanggal($date, 'd M Y') }}</span>
                    </h2>
                    <p class="text-[13px] font-semibold tabular-nums text-[var(--color-text-muted)]">{{ $rp($dailyTotals[$day] ?? 0) }}</p>
                </div>

                <ul class="divide-y divide-[var(--color-border)] overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
                    @foreach ($rows as $trx)
                        <li>
                            {{-- Struk tidak tersedia untuk transaksi terhapus, jadi barisnya bukan link. --}}
                            <{{ $trx->deleted_at ? 'div' : 'a href='.route('receipt.show', $trx->invoice_no) }} class="flex items-start gap-3 p-3 {{ $trx->deleted_at ? '' : 'active:bg-[var(--color-primary-50)] focus-visible:bg-[var(--color-primary-50)]' }}">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-[var(--radius-md)] {{ $trx->status === 'kasbon' ? 'bg-[var(--color-warning-bg)] text-[#92400E]' : 'bg-[var(--color-primary-50)] text-[var(--color-primary-600)]' }}">
                                    @include('reports.partials.payment-icon', ['method' => $trx->payment_method])
                                </span>

                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold">{{ $trx->customer?->name ?? 'Pelanggan umum' }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-[var(--color-text-muted)]">
                                        {{ $trx->created_at->format('H:i') }} &middot; {{ (int) $trx->items_sum_qty }} item
                                        @if ($isOwner && $trx->kasir) &middot; {{ $trx->kasir->name }} @endif
                                    </span>
                                    <span class="block break-all text-[11px] text-[var(--color-text-muted)]">{{ $trx->invoice_no }}</span>
                                </span>

                                <span class="flex shrink-0 flex-col items-end gap-0.5">
                                    <span class="text-sm font-bold tabular-nums {{ $trx->deleted_at ? 'line-through' : '' }}">{{ $rp($trx->total) }}</span>
                                    <span class="text-xs text-[var(--color-text-muted)]">{{ $paymentMethods[$trx->payment_method] ?? ucfirst($trx->payment_method) }}</span>
                                    @if ($trx->notes)
                                        <span class="max-w-[9rem] truncate text-[11px] text-[var(--color-text-muted)]">{{ $trx->notes }}</span>
                                    @endif
                                    @if ($trx->deleted_at)
                                        <span class="rounded-[var(--radius-pill)] bg-[var(--color-danger-bg)] px-2 py-0.5 text-[11px] font-semibold text-[#991B1B]">Dihapus</span>
                                    @else
                                        @if ($trx->edited_at)
                                            <span class="rounded-[var(--radius-pill)] bg-[var(--color-primary-100)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-primary-700)]">Diedit</span>
                                        @endif
                                    @endif
                                </span>
                            </{{ $trx->deleted_at ? 'div' : 'a' }}>

                            @if ($isOwner && $trx->review_note)
                                <p class="mx-3 mb-3 rounded-[var(--radius-sm)] bg-[var(--color-warning-bg)] px-2.5 py-1.5 text-xs font-medium">Perlu dicek: {{ $trx->review_note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($transactions->hasPages())
            <nav class="mt-5 flex items-center justify-between gap-3" aria-label="Halaman daftar transaksi">
                @foreach (['Sebelumnya' => $transactions->previousPageUrl(), 'Berikutnya' => $transactions->nextPageUrl()] as $label => $link)
                    @if ($link)
                        <a href="{{ $link }}" class="{{ $chip }} {{ $chipOff }} {{ $label === 'Berikutnya' ? 'order-3' : '' }}">{{ $label }}</a>
                    @else
                        <span class="{{ $chip }} {{ $chipOff }} opacity-50 {{ $label === 'Berikutnya' ? 'order-3' : '' }}" aria-disabled="true">{{ $label }}</span>
                    @endif
                @endforeach
                <p class="order-2 text-xs text-[var(--color-text-muted)]">{{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</p>
            </nav>
        @endif
    @endif

    @include('reports.partials.filter-sheet', [
        'action' => route('reports.transactions'),
        'showStatus' => $isOwner,
        'sheetTitle' => $isOwner ? 'Filter Laporan' : 'Filter Riwayat',
    ])
    @if ($isOwner)
        @include('reports.partials.export-sheet', [
            'sheetTitle' => 'Export Transaksi',
            'description' => 'Isi file mengikuti periode, filter, dan pencarian di layar',
            'exportParams' => array_merge($params, ['scope' => 'transactions']),
        ])
    @endif
@endsection
