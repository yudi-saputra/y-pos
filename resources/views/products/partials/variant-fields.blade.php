{{-- Satu kartu varian. Dipakai untuk render awal (old input) dan di-clone oleh JS. --}}
@php
    $v = $v ?? [];
    $options = $v['options'] ?? [[]];
    $priceMode = $v['price_mode'] ?? \App\Models\ProductVariant::PRICE_MODE_REPLACE;
    $required = array_key_exists('is_required', $v) ? (bool) $v['is_required'] : true;
    $multiple = (bool) ($v['allow_multiple'] ?? false);
@endphp
<div class="flex flex-col gap-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] p-3" data-variant-item>
    <div class="flex items-center justify-between gap-2">
        <p class="text-[13px] font-semibold" data-variant-number>Varian 1</p>
        <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-danger-bg)] text-[var(--color-danger)]" aria-label="Hapus varian" data-variant-remove>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>
        </button>
    </div>

    <input type="hidden" value="{{ $v['id'] ?? '' }}" data-variant-field="id">

    <div>
        <label class="mb-1.5 block text-[13px] font-medium">Nama Varian <span class="text-[var(--color-danger)]">*</span></label>
        <input type="text" value="{{ $v['name'] ?? '' }}" placeholder="Contoh: Ukuran, Volume, Warna" maxlength="80"
            data-variant-field="name"
            class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
    </div>

    <div class="flex flex-col gap-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[13px] font-medium">Wajib Dipilih</p>
                <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Pelanggan harus memilih opsi ini</p>
            </div>
            <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                <input type="hidden" value="0" data-variant-field="is_required">
                <input type="checkbox" value="1" class="peer sr-only" aria-label="Wajib Dipilih" data-variant-field="is_required" @checked($required)>
                <span class="h-6 w-11 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-5"></span>
            </label>
        </div>

        <div class="border-t border-[var(--color-border)] pt-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[13px] font-medium">Bisa Pilih Banyak</p>
                    <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Pelanggan bisa memilih lebih dari satu opsi</p>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                    <input type="hidden" value="0" data-variant-field="allow_multiple">
                    <input type="checkbox" value="1" class="peer sr-only" aria-label="Bisa Pilih Banyak" data-variant-field="allow_multiple" @checked($multiple)>
                    <span class="h-6 w-11 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                    <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-5"></span>
                </label>
            </div>
        </div>
    </div>

    <div>
        <p class="mb-1.5 text-[13px] font-medium">Tipe Harga</p>
        <div class="grid grid-cols-2 gap-1 rounded-[var(--radius-md)] bg-[var(--color-surface)] p-1 ring-1 ring-[var(--color-border)]">
            <label class="cursor-pointer rounded-[var(--radius-sm)] px-2 py-2.5 text-center text-xs font-medium text-[var(--color-text-muted)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white">
                <input type="radio" value="{{ \App\Models\ProductVariant::PRICE_MODE_ADD }}" class="sr-only" data-variant-price-mode @checked($priceMode === \App\Models\ProductVariant::PRICE_MODE_ADD)>
                Tambah Harga (+)
            </label>
            <label class="cursor-pointer rounded-[var(--radius-sm)] px-2 py-2.5 text-center text-xs font-medium text-[var(--color-text-muted)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white">
                <input type="radio" value="{{ \App\Models\ProductVariant::PRICE_MODE_REPLACE }}" class="sr-only" data-variant-price-mode @checked($priceMode === \App\Models\ProductVariant::PRICE_MODE_REPLACE)>
                Ganti Harga Utama
            </label>
        </div>
        <p class="mt-1.5 text-xs text-[var(--color-text-muted)]" data-variant-price-hint>
            {{ $priceMode === \App\Models\ProductVariant::PRICE_MODE_ADD ? 'Harga opsi ditambahkan ke harga produk utama.' : 'Harga opsi menggantikan harga produk utama. Modal kosong = pakai modal produk.' }}
        </p>
    </div>

    <div>
        <div class="mb-1.5 flex items-center justify-between gap-2">
            <p class="text-[13px] font-medium">Daftar Opsi <span class="text-[var(--color-danger)]">*</span></p>
        </div>

        <div class="flex flex-col gap-2.5" data-option-list>
            @foreach ($options as $option)
                @include('products.partials.variant-option-fields', ['option' => $option])
            @endforeach
        </div>

        <button type="button" class="mt-2.5 flex h-11 w-full items-center justify-center gap-2 rounded-[var(--radius-md)] border border-dashed border-[var(--color-primary-500)] text-sm font-medium text-[var(--color-primary-600)]" data-variant-option-add>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Tambah Opsi Lain
        </button>
    </div>
</div>
