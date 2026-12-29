{{-- Satu baris opsi varian. Dipakai untuk render awal (old input) dan di-clone oleh JS. --}}
@php
    $option = $option ?? [];
@endphp
<div class="rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] p-2.5" data-option-item>
    <div class="flex items-center gap-2">
        <input type="text" value="{{ $option['label'] ?? '' }}" placeholder="Nama Opsi (mis. 100ml, Merah, 38)" maxlength="80"
            data-option-field="label"
            class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
        <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] text-[var(--color-danger)]" aria-label="Hapus opsi" data-option-remove>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>
        </button>
    </div>

    <div class="mt-2 grid grid-cols-2 gap-2">
        <div>
            <label class="mb-1 block text-[11px] text-[var(--color-text-muted)]">Harga <span class="text-[var(--color-danger)]">*</span></label>
            <input type="number" inputmode="decimal" min="0" step="0.01" value="{{ $option['price'] ?? 0 }}"
                data-option-field="price"
                class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
        </div>
        <div>
            <label class="mb-1 block text-[11px] text-[var(--color-text-muted)]">Modal</label>
            <input type="number" inputmode="decimal" min="0" step="0.01" value="{{ $option['cost_price'] ?? '' }}" placeholder="Opsional"
                data-option-field="cost_price"
                class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
        </div>
    </div>

    <div class="mt-2 grid grid-cols-2 gap-2">
        <div>
            <label class="mb-1 block text-[11px] text-[var(--color-text-muted)]">Stok <span class="text-[var(--color-danger)]">*</span></label>
            <input type="number" inputmode="numeric" min="0" max="1000000" step="1" value="{{ $option['stock'] ?? 0 }}"
                data-option-field="stock"
                class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
        </div>
        <div>
            <label class="mb-1 block text-[11px] text-[var(--color-text-muted)]">Kedaluwarsa</label>
            <input type="date" value="{{ $option['expired_at'] ?? '' }}"
                data-option-field="expired_at"
                class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
        </div>
    </div>
</div>
