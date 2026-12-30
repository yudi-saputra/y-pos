@extends('layouts.app')

@section('title', 'Kelola Piutang')
@section('activeTab', 'laporan')
@section('back', route('settings.index'))

@section('hide_header_extras', '1')

@section('content')
    @if (session('status'))
        <div data-flash class="mb-4 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-3.5 py-2.5 text-sm text-[var(--color-primary-700)]" role="status">
            {{ session('status') }}
        </div>
    @endif

    {{-- Search --}}
    <form method="GET" action="{{ route('receivables.index') }}" class="mb-3" role="search">
        <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
            <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input name="q" type="search" value="{{ $search }}" placeholder="Cari nama / no. HP pelanggan..." aria-label="Cari pelanggan" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
        </div>
        <input type="hidden" name="period" value="{{ $period }}">
    </form>

    {{-- Chip periode + tombol filter --}}
    <div class="mb-3 flex items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-[var(--radius-pill)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-1.5 text-xs font-medium text-[var(--color-text)]">
            <svg class="h-4 w-4 text-[var(--color-text-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M3 11h18"/></svg>
            {{ $periodLabel }}
        </span>

        <button type="button" class="grid h-11 w-11 place-items-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]" aria-label="Filter periode" data-receivable-filter-open>
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h10"/><path d="M18 7h2"/><circle cx="16" cy="7" r="2"/><path d="M4 17h2"/><path d="M10 17h10"/><circle cx="8" cy="17" r="2"/></svg>
        </button>
    </div>

    {{-- Statistik: Total Piutang / Transaksi / Pelanggan --}}
    <div class="mb-4 grid grid-cols-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] py-3.5 shadow-[var(--shadow-card)]">
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums text-[var(--color-danger)]">Rp{{ number_format($stats['total'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Total Piutang</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums">{{ $stats['transactions'] }}</p>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Transaksi</p>
        </div>
        <div class="text-center">
            <p class="text-lg font-bold tabular-nums">{{ $stats['customers'] }}</p>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Pelanggan</p>
        </div>
    </div>

    @if ($receivables->isEmpty())
        <x-empty-state class="mt-3" icon="check" title="Tidak ada piutang" text="Tidak ada kasbon belum lunas di periode ini.">
            @if ($period !== 'all')
                <a href="{{ route('receivables.index', ['period' => 'all']) }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-600)] text-white">Lihat Semua Periode</a>
            @endif
        </x-empty-state>
    @else
        <ul class="flex flex-col gap-2.5">
            @foreach ($receivables as $receivable)
                <li class="rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ $receivable->customer_name ?: 'Umum' }}</p>
                            <p class="mt-0.5 truncate text-xs text-[var(--color-text-muted)]">
                                {{ $receivable->transaction?->invoice_no }}
                                @if ($receivable->transaction)
                                    &bull; {{ $receivable->transaction->created_at?->format('d/m/Y') }}
                                @endif
                            </p>
                            @if ($receivable->customer)
                                <p class="mt-0.5 truncate text-xs text-[var(--color-text-muted)]">{{ $receivable->customer->phone }}</p>
                            @endif
                            @if ($receivable->due_date)
                                <p @class(['mt-0.5 text-xs font-medium', 'text-[var(--color-danger)]' => $receivable->due_date->lt(today())])>Jatuh tempo {{ $receivable->due_date->format('d/m/Y') }}</p>
                            @endif
                            @if ($receivable->transaction?->notes)
                                <p class="mt-0.5 break-words text-xs text-[var(--color-text-muted)]">{{ $receivable->transaction->notes }}</p>
                            @endif
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="text-sm font-bold text-[var(--color-danger)]">Rp{{ number_format((float) $receivable->remaining, 0, ',', '.') }}</p>
                            <p class="mt-0.5 text-[11px] text-[var(--color-text-muted)]">dari Rp{{ number_format((float) $receivable->total_amount, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="mt-2 flex items-center justify-between border-t border-[var(--color-border)] pt-2.5">
                        @if ($receivable->due_date?->lt(today()))
                            <span class="rounded-[var(--radius-pill)] bg-[var(--color-danger-bg)] px-2 py-0.5 text-[11px] font-semibold text-[#991B1B]">Lewat tempo</span>
                        @else
                            <span class="rounded-[var(--radius-pill)] bg-[var(--color-warning-bg)] px-2 py-0.5 text-[11px] font-semibold text-[var(--color-warning)]">Belum Lunas</span>
                        @endif

                        <button type="button" class="inline-flex h-11 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-xs font-semibold text-white" data-receivable-pay-open data-receivable-pay-url="{{ route('receivables.payments.store', $receivable) }}" data-receivable-name="{{ $receivable->customer_name ?: 'Umum' }}" data-receivable-remaining="{{ (float) $receivable->remaining }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                            Bayar
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Bottom sheet: Filter Piutang --}}
    <div class="fixed inset-0 z-50 hidden" data-receivable-filter-sheet>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-receivable-filter-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="receivable-filter-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="receivable-filter-title" class="text-base font-semibold">Filter Piutang</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-receivable-filter-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="GET" action="{{ route('receivables.index') }}" class="flex flex-col gap-4">
                <input type="hidden" name="q" value="{{ $search }}">

                <div>
                    <p class="text-[13px] font-medium">Periode Kasbon</p>
                    <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Berdasarkan tanggal transaksi kasbon dibuat.</p>

                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($periods as $key => $label)
                            @if ($key !== 'custom')
                                <label class="cursor-pointer rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)]">
                                    <input type="radio" name="period" value="{{ $key }}" class="sr-only" @checked($period === $key)>
                                    {{ $label }}
                                </label>
                            @endif
                        @endforeach

                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)]">
                            <input type="radio" name="period" value="custom" class="sr-only" @checked($period === 'custom')>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M3 11h18"/></svg>
                            Pilih Tanggal
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="receivable-from" class="mb-1.5 block text-xs text-[var(--color-text-muted)]">Dari</label>
                        <input id="receivable-from" name="from" type="date" value="{{ $from }}" class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none">
                    </div>
                    <div>
                        <label for="receivable-to" class="mb-1.5 block text-xs text-[var(--color-text-muted)]">Sampai</label>
                        <input id="receivable-to" name="to" type="date" value="{{ $to }}" class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none">
                    </div>
                </div>

                <div class="flex gap-2.5">
                    <a href="{{ route('receivables.index') }}" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-bg)] text-sm font-semibold text-[var(--color-text)] ring-1 ring-[var(--color-border)]">Reset</a>
                    <button type="submit" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white">Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Bottom sheet: Bayar Piutang --}}
    <div class="fixed inset-0 z-50 hidden" data-receivable-pay-sheet>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-receivable-pay-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="receivable-pay-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="receivable-pay-title" class="text-base font-semibold">Bayar Piutang</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-receivable-pay-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <p class="mb-3 truncate text-sm text-[var(--color-text-muted)]">
                <span class="font-semibold text-[var(--color-text)]" data-receivable-pay-name></span>
                &bull; Sisa: <span data-receivable-pay-remaining></span>
            </p>

            <form method="POST" action="" class="flex flex-col gap-4" novalidate data-receivable-pay-form>
                @csrf

                @error('amount')
                    <p class="rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] px-3.5 py-2.5 text-sm text-[var(--color-danger)]" role="alert">{{ $message }}</p>
                @enderror

                <div>
                    <label for="pay-amount" class="mb-1.5 block text-[13px] font-medium">Jumlah Bayar (Rp) <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="pay-amount" name="amount" type="number" inputmode="decimal" min="1" step="0.01" value="{{ old('amount') }}" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-receivable-pay-amount>

                    <button type="button" class="mt-2 text-xs font-semibold text-[var(--color-primary-600)] underline" data-receivable-pay-full>Bayar penuh</button>
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Metode Pembayaran <span class="text-[var(--color-danger)]">*</span></p>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Metode pembayaran">
                        @foreach ($paymentMethods as $value => $label)
                            <label class="cursor-pointer rounded-[var(--radius-md)] border border-[var(--color-border)] px-3 py-3 text-center text-sm font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white">
                                <input type="radio" name="method" value="{{ $value }}" class="sr-only" @checked(old('method', 'tunai') === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="pay-date" class="mb-1.5 block text-[13px] font-medium">Tanggal Bayar <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="pay-date" name="paid_at" type="date" value="{{ old('paid_at', now()->format('Y-m-d')) }}" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                </div>

                <div>
                    <label for="pay-note" class="mb-1.5 block text-[13px] font-medium">Catatan (Opsional)</label>
                    <textarea id="pay-note" name="note" rows="2" maxlength="255" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('note') }}</textarea>
                </div>

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Menyimpan...">
                    Simpan Pembayaran
                </button>
            </form>
        </div>
    </div>
@endsection
