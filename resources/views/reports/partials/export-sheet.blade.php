{{-- Bottom sheet: Export Laporan (XLSX / CSV / PDF) --}}
<div class="fixed inset-0 z-50 hidden" data-report-export-sheet>
    <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-report-export-close></div>

    <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="report-export-title">
        <div class="mb-2 flex items-center justify-between">
            <h2 id="report-export-title" class="text-base font-semibold">{{ $sheetTitle ?? 'Export Laporan' }}</h2>
            <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-report-export-close>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
            </button>
        </div>

        <p class="mb-4 text-sm text-[var(--color-text-muted)]">{{ $description ?? 'Pilih format file atau cetak laporan penjualan' }}</p>

        @php
            $query = $exportParams ?? array_filter([
                'period' => $period,
                'from' => $from,
                'to' => $to,
            ], fn ($value) => $value !== '' && $value !== null);
        @endphp

        <ul class="flex flex-col gap-2.5">
            <li>
                <a href="{{ route('reports.export', ['format' => 'xlsx'] + $query) }}" download class="flex items-center gap-3 rounded-[var(--radius-md)] border border-[var(--color-success)] bg-[var(--color-success-bg,#ECFDF5)] p-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] text-[var(--color-success)]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3v5h5"/><path d="M19 8v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7z"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">Excel (XLSX)</span>
                        <span class="block text-xs text-[var(--color-text-muted)]">Format spreadsheet untuk analisis data</span>
                    </span>
                </a>
            </li>

            <li>
                <a href="{{ route('reports.export', ['format' => 'csv'] + $query) }}" download class="flex items-center gap-3 rounded-[var(--radius-md)] border border-[var(--color-primary-200)] bg-[var(--color-primary-50)] p-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] text-[var(--color-primary-600)]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">CSV</span>
                        <span class="block text-xs text-[var(--color-text-muted)]">Format tabel sederhana dan universal</span>
                    </span>
                </a>
            </li>

            <li>
                <a href="{{ route('reports.export', ['format' => 'pdf'] + $query) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-[var(--radius-md)] border border-[var(--color-danger)] bg-[var(--color-danger-bg)] p-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] text-[var(--color-danger)]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3v5h5"/><path d="M19 8v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7z"/><path d="M9 14h6"/><path d="M9 18h4"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold">PDF</span>
                        <span class="block text-xs text-[var(--color-text-muted)]">Format dokumen siap cetak</span>
                    </span>
                </a>
            </li>
        </ul>
    </div>
</div>
