{{-- Modal konfirmasi aksi destruktif — seragam untuk checkout, hapus produk, kategori, diskon, dll. --}}
<div class="fixed inset-0 z-[60] hidden items-center justify-center px-4" data-confirm-modal>
    <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-confirm-cancel></div>

    <div class="relative w-full max-w-sm rounded-[var(--radius-lg)] bg-[var(--color-surface)] p-5 text-center" role="alertdialog" aria-modal="true" aria-labelledby="confirm-modal-title">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]">
            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
        </span>

        <h2 id="confirm-modal-title" class="mt-4 text-lg font-bold" data-confirm-title>Hapus Item?</h2>
        <p class="mt-2 text-sm leading-relaxed text-[var(--color-text-muted)]" data-confirm-message></p>

        <div class="mt-5 flex gap-2.5">
            <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-surface)] text-sm font-semibold text-[var(--color-text)] ring-1 ring-[var(--color-border)]" data-confirm-cancel>
                Batal
            </button>

            <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-danger)] text-sm font-semibold text-white" data-confirm-ok>
                Hapus
            </button>
        </div>
    </div>
</div>
