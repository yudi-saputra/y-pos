{{-- Pesan sukses setelah simpan. --}}
@if (session('status'))
    <div data-flash class="mb-4 flex items-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-success-bg)] px-3.5 py-3 text-sm font-medium text-[var(--color-text)]" role="status">
        <svg class="h-5 w-5 shrink-0 text-[var(--color-success)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
        {{ session('status') }}
    </div>
@endif
