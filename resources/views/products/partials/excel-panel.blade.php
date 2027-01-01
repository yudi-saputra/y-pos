{{-- Panel Import dan Export Excel --}}
<div @class(['fixed inset-0 z-50', 'hidden' => ! $errors->has('file')]) data-excel-modal>
    <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-excel-modal-close></div>

    <div class="absolute inset-x-0 bottom-0 mx-auto max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] px-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="excel-modal-title">
        <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
            <h2 id="excel-modal-title" class="text-base font-semibold">Import dan Export</h2>
            <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-excel-modal-close>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
            </button>
        </div>

        <h3 class="text-sm font-semibold">Export</h3>
        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">{{ $stats['total'] }} produk dalam satu file Excel.</p>
        <a href="{{ route('products.export') }}" download class="mt-2.5 flex h-12 items-center justify-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-sm font-semibold text-[var(--color-primary-700)]">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="m8 11 4 4 4-4"/><path d="M5 20h14"/></svg>
            Unduh Data Produk
        </a>

        <form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" class="mt-5 flex flex-col gap-4 border-t border-[var(--color-border)] pt-5" data-excel-import>
            @csrf
            <h3 class="text-sm font-semibold">Import</h3>

            <div class="flex gap-3">
                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-xs font-bold text-[var(--color-primary-700)]" aria-hidden="true">1</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm">Isi data di template.</p>
                    <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Varian ditulis satu baris per opsi, dengan Nama Produk yang sama. Produk yang namanya sudah ada dilewati.</p>
                    <a href="{{ route('products.template') }}" download class="mt-1 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--color-primary-600)]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="m8 11 4 4 4-4"/><path d="M5 20h14"/></svg>
                        Unduh Template
                    </a>
                </div>
            </div>

            <div class="flex gap-3">
                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-xs font-bold text-[var(--color-primary-700)]" aria-hidden="true">2</span>
                <div class="min-w-0 flex-1">
                    <p class="mb-2 text-sm">Pilih file yang sudah diisi.</p>
                    <label class="flex min-h-16 cursor-pointer flex-col items-center justify-center rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] px-3 py-3 text-center has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-[var(--color-primary-200)]">
                        <span class="text-sm font-semibold text-[var(--color-primary-700)] [overflow-wrap:anywhere]" data-excel-file-name>Pilih File</span>
                        <span class="mt-0.5 text-xs text-[var(--color-text-muted)]">.xlsx, .xls, atau .csv. Maksimal 1000 baris.</span>
                        <input name="file" type="file" accept=".xlsx,.xls,.csv" class="sr-only" data-excel-file>
                    </label>
                    @error('file')
                        <p class="mt-1 text-xs text-[var(--color-danger)]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white disabled:opacity-50" disabled data-excel-submit data-loading-text="Mengimpor...">
                Import Produk
            </button>
        </form>
    </div>
</div>

