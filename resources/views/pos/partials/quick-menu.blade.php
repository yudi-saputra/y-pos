{{-- Menu Pintas (owner): pilihan menu disimpan per perangkat, lihat resources/js/quick-menu.js. --}}
@php
    $items = [
        ['tambah', 'Tambah Produk', route('products.index').'#tambah', true, '<path d="M12 5v14"/><path d="M5 12h14"/>'],
        ['produk', 'Produk', route('products.index'), true, '<path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"/><path d="M4 7l8 4 8-4"/><path d="M12 11v10"/>'],
        ['kategori', 'Kategori', route('categories.index'), true, '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
        ['diskon', 'Diskon', route('discounts.index'), true, '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>'],
        ['pelanggan', 'Pelanggan', route('customers.index'), false, '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
        ['piutang', 'Piutang', route('receivables.index'), false, '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        ['kas', 'Kas', route('reports.cash'), false, '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>'],
        ['kasir', 'Kasir', route('cashiers.index'), false, '<circle cx="9" cy="8" r="3.5"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 8.5a3 3 0 0 1 0 5"/><path d="M19 21a6 6 0 0 0-3-5.2"/>'],
        ['printer', 'Printer', route('settings.receipt'), false, '<path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="1"/><path d="M7 16h10v4H7z"/>'],
        ['qris', 'QRIS', route('settings.qris'), false, '<rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2z"/><path d="M18 18h2v2h-2z"/>'],
    ];
@endphp
<div class="fixed inset-0 z-50 hidden items-center justify-center px-4" data-quick-menu>
    <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-quick-menu-close></div>

    <div class="relative max-h-[85vh] w-full max-w-sm overflow-y-auto rounded-[var(--radius-lg)] bg-[var(--color-surface)] px-4 pb-4 shadow-lg" role="dialog" aria-modal="true" aria-labelledby="quick-menu-title">
        <div class="sticky top-0 z-10 -mx-4 mb-3 flex items-center justify-between gap-2 border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
            <h2 id="quick-menu-title" class="text-base font-semibold">Menu Pintas</h2>
            <div class="flex items-center gap-2">
                <button type="button" class="h-11 rounded-[var(--radius-md)] px-3 text-sm font-semibold text-[var(--color-primary-600)]" aria-pressed="false" data-quick-menu-edit>Atur</button>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-quick-menu-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>
        </div>

        <p class="mb-2 hidden text-xs text-[var(--color-text-muted)]" data-quick-menu-hint>Ketuk menu untuk menampilkan atau menyembunyikannya.</p>
        <p class="hidden py-6 text-center text-sm text-[var(--color-text-muted)]" data-quick-menu-empty>Belum ada menu. Tekan Atur untuk memilih.</p>

        <ul class="group/grid grid grid-cols-4 gap-x-2 gap-y-3" data-quick-menu-grid>
            @foreach ($items as [$key, $label, $url, $isDefault, $icon])
                <li data-quick-item="{{ $key }}" data-default="{{ $isDefault ? '1' : '0' }}">
                    <a href="{{ $url }}" class="group/item relative flex min-h-20 flex-col items-center gap-1.5 rounded-[var(--radius-md)] py-2 text-center active:scale-[0.97]">
                        <span class="grid h-12 w-12 place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)] group-data-[editing]/grid:group-aria-[checked=false]/item:bg-[var(--color-bg)] group-data-[editing]/grid:group-aria-[checked=false]/item:text-[var(--color-text-faint)]">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                        </span>
                        <span class="text-xs font-medium leading-tight">{{ $label }}</span>
                        <span class="absolute right-1 top-1 hidden h-5 w-5 place-items-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] text-transparent group-data-[editing]/grid:grid group-aria-[checked=true]/item:border-[var(--color-primary-600)] group-aria-[checked=true]/item:bg-[var(--color-primary-600)] group-aria-[checked=true]/item:text-white" aria-hidden="true">
                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
