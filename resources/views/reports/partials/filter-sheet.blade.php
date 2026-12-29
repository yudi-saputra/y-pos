{{-- Bottom sheet: Filter Laporan (periode + status + metode bayar) --}}
@php
    $showStatus = $showStatus ?? false;
    $showPayment = $showPayment ?? true;
    $hidden = $hidden ?? [];
    $resetUrl = $resetUrl ?? $action;
    $sheetTitle = $sheetTitle ?? 'Filter Laporan';
@endphp

<div class="fixed inset-0 z-50 hidden" data-report-filter-sheet>
    <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-report-filter-close></div>

    <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="report-filter-title">
        <div class="mb-4 flex items-center justify-between">
            <h2 id="report-filter-title" class="text-base font-semibold">{{ $sheetTitle }}</h2>
            <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-report-filter-close>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
            </button>
        </div>

        <form method="GET" action="{{ $action }}" class="group/filter flex flex-col gap-4">
            @foreach ($hidden as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            @if (! empty($search))
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            <div>
                <p class="text-[13px] font-medium">Periode Waktu</p>
                <div class="mt-2.5 flex flex-wrap gap-2">
                    @foreach ($presets as $key => $label)
                        @if ($key !== 'custom')
                            <label class="cursor-pointer rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)]">
                                <input type="radio" name="period" value="{{ $key }}" class="sr-only" @checked($period === $key)>
                                {{ $label }}
                            </label>
                        @endif
                    @endforeach

                    <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)]">
                        <input type="radio" name="period" value="custom" class="sr-only" @checked($period === 'custom')>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M3 11h18"/></svg>
                        Pilih Tanggal
                    </label>
                </div>
            </div>

            {{-- Input tanggal hanya muncul saat "Pilih Tanggal" dipilih, agar tidak diisi lalu diabaikan. --}}
            <div class="hidden grid-cols-2 gap-2 group-has-[input[value=custom]:checked]/filter:grid">
                <div>
                    <label for="report-from" class="mb-1.5 block text-xs text-[var(--color-text-muted)]">Dari</label>
                    <input id="report-from" name="from" type="date" value="{{ $from }}" class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none">
                </div>
                <div>
                    <label for="report-to" class="mb-1.5 block text-xs text-[var(--color-text-muted)]">Sampai</label>
                    <input id="report-to" name="to" type="date" value="{{ $to }}" class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none">
                </div>
            </div>

            @if ($showStatus)
                <div>
                    <p class="text-[13px] font-medium">Status Transaksi</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($statuses as $key => $label)
                            <label class="cursor-pointer rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)]">
                                <input type="radio" name="status" value="{{ $key }}" class="sr-only" @checked($status === $key)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($showPayment)
            <div>
                <p class="text-[13px] font-medium">Metode Pembayaran</p>
                <div class="mt-2.5 flex flex-wrap gap-2">
                    <label class="cursor-pointer rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)]">
                        <input type="radio" name="payment" value="all" class="sr-only" @checked($payment === 'all')>
                        Semua
                    </label>
                    @foreach ($paymentMethods as $key => $label)
                        <label class="cursor-pointer rounded-[var(--radius-pill)] border border-[var(--color-border)] px-3 py-2 text-xs font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-700)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)]">
                            <input type="radio" name="payment" value="{{ $key }}" class="sr-only" @checked($payment === $key)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="flex gap-2.5">
                <a href="{{ $resetUrl }}" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-bg)] text-sm font-semibold text-[var(--color-text)] ring-1 ring-[var(--color-border)]">Reset</a>
                <button type="submit" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white">Terapkan</button>
            </div>
        </form>
    </div>
</div>
