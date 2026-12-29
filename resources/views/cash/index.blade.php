@extends('layouts.app')

@section('title', 'Kas')
@section('activeTab', 'laporan')
@section('back', route('pos.index'))
@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-11 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-sm font-semibold text-white" data-cash-add-open>
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Tambah
    </button>
@endsection

@section('content')
    @php
        $rp = fn ($value) => 'Rp'.number_format((float) $value, 0, ',', '.');
        $tanggal = fn ($date, $format = 'd M Y') => $date->copy()->locale('id')->translatedFormat($format);
        $rangeText = $rangeFrom->isSameDay($rangeTo) ? $tanggal($rangeFrom) : $tanggal($rangeFrom).' – '.$tanggal($rangeTo);

        $isIncome = $kind === 'income';
        $noun = $isIncome ? 'pemasukan' : 'pengeluaran';
        $rows = $isIncome ? $incomes : $expenses;
        $total = $isIncome ? $totalIncome : $totalExpense;

        $periodQuery = array_filter([
            'period' => $period,
            'from' => $period === 'custom' ? $from : null,
            'to' => $period === 'custom' ? $to : null,
        ]);
        $url = fn (array $override) => route('reports.cash', array_filter(array_merge(['kind' => $kind], $periodQuery, $override), fn ($value) => $value !== null));

        $byCategory = $rows->groupBy('category')->map(fn ($items) => (float) $items->sum('amount'))->sortDesc();
    @endphp

    @if (session('status'))
        <div data-flash class="mb-3 rounded-[var(--radius-md)] bg-[var(--color-success-bg)] px-3.5 py-2.5 text-sm font-medium text-[#166534]" role="status">
            {{ session('status') }}
        </div>
    @endif

    @include('cash.partials.tabs', ['active' => 'kas'])
    @include('reports.partials.period-chips')

    {{-- Dua total sekaligus jadi pemilih daftar. Yang dipilih diisi warna, bukan diberi garis tebal. --}}
    <div class="mt-3 grid grid-cols-2 gap-3">
        @foreach ([
            'expense' => ['Total Pengeluaran', $totalExpense, 'bg-[var(--color-danger-bg)]', 'text-[#991B1B]', 'M12 19V5M6 11l6-6 6 6'],
            'income' => ['Total Pemasukan', $totalIncome, 'bg-[var(--color-success-bg)]', 'text-[#166534]', 'M12 5v14M6 13l6 6 6-6'],
        ] as $key => [$label, $value, $tint, $ink, $arrow])
            @php $selected = $kind === $key; @endphp
            <a href="{{ $url(['kind' => $key]) }}" @class([
                'min-w-0 rounded-[var(--radius-lg)] p-3.5 transition active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-primary-500)]',
                $tint => $selected,
                'bg-[var(--color-surface)] shadow-[var(--shadow-card)]' => ! $selected,
            ]) @if ($selected) aria-current="true" @endif>
                <span class="flex items-center gap-2">
                    <span @class(['grid h-7 w-7 shrink-0 place-items-center rounded-full', $ink, 'bg-[var(--color-surface)]' => $selected, $tint => ! $selected])>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $arrow }}"/></svg>
                    </span>
                    <span @class(['truncate text-xs', 'font-semibold '.$ink => $selected, 'font-medium text-[var(--color-text-muted)]' => ! $selected])>{{ $label }}</span>
                </span>
                <span class="mt-2 block truncate text-xl font-bold tabular-nums {{ $ink }}">{{ $rp($value) }}</span>
            </a>
        @endforeach
    </div>
    <p class="mt-2 px-1 text-xs text-[var(--color-text-muted)]">{{ $rangeText }} &middot; catatan manual, penjualan tidak termasuk</p>

    @if ($byCategory->count() > 1)
        <section class="mt-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)]">
            <h2 class="text-sm font-semibold">Per Kategori</h2>
            <ul class="mt-2 flex flex-col gap-3">
                @foreach ($byCategory as $category => $amount)
                    @php $share = $total > 0 ? round($amount / $total * 100) : 0; @endphp
                    <li>
                        <div class="flex items-baseline justify-between gap-2 text-sm">
                            <span class="font-medium">{{ $category }} <span class="text-xs font-normal text-[var(--color-text-muted)]">{{ $share }}%</span></span>
                            <span class="font-semibold tabular-nums">{{ $rp($amount) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-[var(--radius-pill)] bg-[var(--color-primary-50)]">
                            <div class="h-full rounded-[var(--radius-pill)] bg-[var(--color-primary-500)]" style="width: {{ max(2, $share) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($rows->isEmpty())
        <x-empty-state class="mt-3" icon="wallet" title="Belum ada data {{ $noun }}" text="Belum ada catatan pada periode ini.">
            <button type="button" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-50)] text-[var(--color-primary-700)]" data-cash-add-open>Catat {{ $noun }}</button>
        </x-empty-state>
    @else
        @foreach ($rows->groupBy(fn ($row) => $row->date->format('Y-m-d')) as $items)
            @php $date = $items->first()->date; @endphp
            <section class="mt-5">
                <div class="mb-2 flex items-baseline justify-between gap-3 px-1">
                    <h2 class="text-[13px] font-semibold">
                        {{ $date->isToday() ? 'Hari ini' : ($date->isYesterday() ? 'Kemarin' : $tanggal($date, 'l')) }}
                        <span class="font-normal text-[var(--color-text-muted)]">&middot; {{ $tanggal($date) }}</span>
                    </h2>
                    <p class="text-[13px] font-semibold tabular-nums text-[var(--color-text-muted)]">{{ $rp($items->sum('amount')) }}</p>
                </div>

                <ul class="divide-y divide-[var(--color-border)] rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
                    @foreach ($items as $row)
                        <li class="flex items-center gap-2 py-2 pl-3 pr-1">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold">{{ $row->category }}</p>
                                @if ($row->description && $row->description !== '-')
                                    <p class="break-words text-xs">{{ $row->description }}</p>
                                @endif
                                @if ($row->creator)
                                    <p class="text-xs text-[var(--color-text-muted)]">Dicatat {{ $row->creator->name }}</p>
                                @endif
                            </div>

                            <p class="shrink-0 text-sm font-bold tabular-nums {{ $isIncome ? 'text-[#166534]' : 'text-[#991B1B]' }}">{{ $isIncome ? '+' : '−' }}{{ $rp($row->amount) }}</p>

                            <form method="POST" action="{{ $isIncome ? route('reports.cash.incomes.destroy', $row) : route('reports.cash.expenses.destroy', $row) }}"
                                data-confirm="Catatan {{ $noun }} {{ $row->category }} {{ $rp($row->amount) }} akan dihapus. Tindakan ini tidak bisa dibatalkan."
                                data-confirm-title="Hapus Catatan {{ ucfirst($noun) }}?"
                                data-confirm-button="Hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="grid h-11 w-11 place-items-center rounded-full text-[var(--color-text-muted)] hover:bg-[var(--color-danger-bg)] hover:text-[var(--color-danger)]" aria-label="Hapus catatan {{ $row->category }} {{ $rp($row->amount) }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    @endif

    {{-- Bottom sheet: Tambah Pengeluaran / Pemasukan --}}
    <div class="fixed inset-0 z-50 {{ $errors->any() ? '' : 'hidden' }}" data-cash-add-sheet>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-cash-add-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="cash-add-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="cash-add-title" class="text-base font-semibold" data-cash-add-title>{{ $kind === 'income' ? 'Tambah Pemasukan' : 'Tambah Pengeluaran' }}</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-cash-add-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ $kind === 'income' ? route('reports.cash.incomes.store') : route('reports.cash.expenses.store') }}" class="flex flex-col gap-4" novalidate data-cash-add-form>
                @csrf

                <div>
                    <label for="cash-date" class="mb-1.5 block text-[13px] font-medium">Tanggal <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="cash-date" name="date" type="date" value="{{ old('date', now()->format('Y-m-d')) }}" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('date')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cash-amount" class="mb-1.5 block text-[13px] font-medium">Jumlah (Rp) <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="cash-amount" name="amount" type="number" inputmode="decimal" min="1" step="0.01" value="{{ old('amount') }}" placeholder="0" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    <p class="mt-1 text-xs font-semibold tabular-nums text-[var(--color-text-muted)]" aria-live="polite" data-cash-amount-preview></p>
                    @error('amount')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset>
                    <legend class="mb-1.5 text-[13px] font-medium">Kategori <span class="text-[var(--color-danger)]">*</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($kind === 'income' ? $incomeCategories : $expenseCategories as $category)
                            <label class="inline-flex min-h-11 cursor-pointer items-center rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3.5 text-[13px] font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)]">
                                <input type="radio" name="category" value="{{ $category }}" class="sr-only" required @checked(old('category') === $category)>
                                {{ $category }}
                            </label>
                        @endforeach
                    </div>
                    @error('category')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="cash-description" class="mb-1.5 block text-[13px] font-medium">Deskripsi (Opsional)</label>
                    <textarea id="cash-description" name="description" rows="2" maxlength="500" placeholder="Keterangan tambahan..." class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Menyimpan...">
                    Simpan
                </button>
            </form>
        </div>
    </div>

    @include('reports.partials.filter-sheet', [
        'action' => route('reports.cash'),
        'resetUrl' => route('reports.cash', ['kind' => $kind]),
        'hidden' => ['kind' => $kind],
        'showPayment' => false,
    ])
@endsection
