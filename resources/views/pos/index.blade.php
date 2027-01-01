@extends('layouts.app')

@section('document_title', 'Kasir | Y-POS')

@section('content')
    {{-- Layar Kasir (PRD §D): search, chip kategori, grid produk 2 kolom. --}}
    <div data-pos-screen>
        {{-- Search --}}
        <div class="mb-3 flex items-center gap-2">
            <div class="flex h-12 flex-1 items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" value="" placeholder="Cari produk..." aria-label="Cari produk" autocomplete="off" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]" data-pos-search>
            </div>

            @if (auth()->user()?->isOwner())
                <button type="button" class="grid h-12 w-12 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-white" aria-label="Menu pintas" aria-haspopup="dialog" data-quick-menu-open>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
                </button>
            @endif
        </div>

        {{-- Chip kategori (horizontal scroll) + tombol List/Grid yang diam di kanan --}}
        <div class="mb-3 flex items-center gap-2">
            <div class="-ml-4 flex min-w-0 flex-1 gap-2 overflow-x-auto pb-1 pl-4 motion-safe:scroll-smooth [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Filter kategori" data-pos-chips>
                <button type="button" role="tab" aria-selected="true"
                    class="shrink-0 whitespace-nowrap rounded-[var(--radius-pill)] bg-[var(--color-primary-600)] px-3.5 py-1.5 text-xs font-medium text-white transition"
                    data-pos-category="" data-pos-category-name="Semua">
                    Semua ({{ $products->count() }})
                </button>

                @foreach ($categories as $category)
                    <button type="button" role="tab" aria-selected="false"
                        class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-[var(--radius-pill)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-1.5 text-xs font-medium text-[var(--color-text)] transition"
                        data-pos-category="{{ $category->uuid }}" data-pos-category-name="{{ $category->name }}">
                        <x-category-icon :name="$category->icon" class="h-3.5 w-3.5" />
                        {{ $category->name }} ({{ $counts[$category->id] ?? 0 }})
                    </button>
                @endforeach
            </div>

            <button type="button"
                class="relative mb-1 grid h-8 w-8 shrink-0 place-items-center rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)] transition active:scale-95 before:absolute before:-inset-1.5 before:content-['']"
                aria-label="Ubah tampilan produk"
                title="Ubah tampilan produk"
                aria-pressed="false"
                data-pos-view-toggle>
                <svg class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-pos-view-icon="grid"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-pos-view-icon="list"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
            </button>
        </div>

        {{-- Grid produk 2 kolom (mode list diatur lewat data-pos-view) --}}
        <div class="grid grid-cols-2 gap-3" data-pos-grid data-pos-view="grid">
            @foreach ($products as $product)
                @php $status = $product->stockStatus(); @endphp
                <button type="button"
                    class="pos-card"
                    data-pos-product
                    data-product-id="{{ $product->id }}"
                    data-product-uuid="{{ $product->uuid }}"
                    data-product-name="{{ $product->name }}"
                    data-product-price="{{ (float) $product->price }}"
                    data-product-cost="{{ $product->cost_price !== null ? (float) $product->cost_price : '' }}"
                    data-product-stock="{{ $product->displayStock() }}"
                    data-product-manage-stock="{{ $product->manage_stock ? '1' : '0' }}"
                    data-product-unit="{{ $product->unit }}"
                    data-product-category="{{ $product->category?->uuid }}"
                    data-product-category-name="{{ $product->category?->name }}"
                    data-product-status="{{ $status }}"
                    @disabled($status === 'empty')>
                    <div class="pos-card-thumb">
                        @if ($product->image_path)
                            <img src="{{ Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}" class="h-full w-full object-cover" loading="lazy">
                        @else
                            <span class="pos-card-initials">{{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}</span>
                        @endif

                        @if ($status === 'empty')
                            <span class="pos-card-status bg-[var(--color-danger)]">Stok habis</span>
                        @elseif ($status === 'low')
                            <span class="pos-card-status bg-[var(--color-warning-bg)] text-[#92400E]">Sisa {{ $product->displayStock() }}</span>
                        @endif
                    </div>

                    <div class="pos-card-info">
                        <p class="pos-card-name">{{ $product->name }}</p>
                        <p class="pos-card-stock">
                            Stok: {{ $status === 'unlimited' ? '∞' : $product->displayStock() }} {{ $product->unit }}
                        </p>
                        <p class="pos-card-price">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>
                    </div>

                    <span class="pos-card-action grid h-7 w-7 place-items-center rounded-full bg-[var(--color-primary-600)] text-white shadow" aria-hidden="true" data-pos-plus>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                    </span>

                    <span data-pos-qty class="hidden pos-card-action min-w-7 place-items-center rounded-[var(--radius-pill)] bg-[var(--color-danger)] px-1.5 py-1 text-[11px] font-bold text-white shadow">0</span>
                </button>
            @endforeach
        </div>

        <x-empty-state icon="search" title="Produk tidak ditemukan" text="Coba kata kunci atau kategori lain." hidden data-pos-empty />

        {{-- Ruang supaya baris terakhir tidak tertutup floating cart bar --}}
        <div class="h-16" aria-hidden="true"></div>

        {{-- Floating cart bar (muncul bila keranjang tidak kosong) --}}
        <a href="{{ route('checkout.index') }}" data-bottom-bar class="fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+4rem+12px+var(--nav-raise,0px))] z-30 mx-auto hidden max-w-3xl items-center gap-3 rounded-[var(--radius-lg)] bg-[var(--color-primary-600)] px-4 py-3 text-white shadow-lg active:scale-[0.99]" data-pos-cart-bar>
            <span class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/20">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.6 11.2A2 2 0 0 0 9.6 17h8.2a2 2 0 0 0 2-1.6L21 8H6"/></svg>
                <span class="absolute -right-1 -top-1 grid min-w-5 place-items-center rounded-[var(--radius-pill)] bg-[var(--color-danger)] px-1 text-[11px] font-bold leading-5" data-pos-cart-count>0</span>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold" data-pos-cart-items>0 item</span>
                <span class="block text-xs text-white/80" data-pos-cart-total>Rp0</span>
            </span>
            <span class="flex shrink-0 items-center gap-1.5 text-sm font-semibold">
                Checkout
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </span>
        </a>

        {{-- Data varian untuk pemilih opsi (hanya produk yang punya varian) --}}
        <script type="application/json" data-variants-json>{!! json_encode((object) $variants) !!}</script>
    </div>

    {{-- Bottom sheet pemilih varian --}}
    <div class="fixed inset-0 z-50 hidden" data-variant-picker>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-variant-picker-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="variant-picker-title">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 id="variant-picker-title" class="truncate text-base font-semibold" data-variant-picker-title>Pilih Varian</h2>
                <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-variant-picker-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <div data-variant-picker-body></div>

            <button type="button" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white" data-variant-picker-confirm>
                Tambah ke Keranjang
            </button>
        </div>
    </div>

    @if (auth()->user()?->isOwner())
        @include('pos.partials.quick-menu')
    @endif
@endsection
