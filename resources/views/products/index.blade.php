@extends('layouts.app')

@section('title', 'Kelola Produk')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))
@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-product-modal-open="create">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Tambah
    </button>
@endsection

@section('content')
    <x-settings.status />

    {{-- Pencarian: ketik langsung difilter otomatis (debounce), Enter tetap submit. --}}
    <div class="mb-3 flex gap-2">
        <form method="GET" action="{{ route('products.index') }}" class="min-w-0 flex-1" role="search" data-product-search>
            <div class="flex h-12 items-center gap-2 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-1.5 pr-1.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <button type="submit" class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-[var(--color-text-faint)] transition hover:bg-[var(--color-bg)] hover:text-[var(--color-primary-600)]" aria-label="Cari produk">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
                <input name="q" type="search" value="{{ $search }}" placeholder="Cari produk..." aria-label="Cari produk" autocomplete="off" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)] [&::-webkit-search-cancel-button]:hidden">
                    <button type="button" @class(['grid h-11 w-11 shrink-0 place-items-center rounded-full text-[var(--color-text-muted)] transition hover:bg-[var(--color-bg)]', 'hidden' => $search === '']) aria-label="Hapus kata kunci" data-search-clear>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                    </button>
            </div>
            @if ($categoryFilter > 0)
                <input type="hidden" name="category" value="{{ $categoryFilter }}">
            @endif
            @if ($stockFilter !== '')
                <input type="hidden" name="stock" value="{{ $stockFilter }}">
            @endif
        </form>
        <button type="button" class="grid h-12 w-12 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" aria-label="Import dan export" data-excel-modal-open>
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
        </button>
    </div>

    {{-- Ringkasan stok sekaligus filter. --}}
    <nav class="mb-3 grid grid-cols-3 gap-2" aria-label="Filter stok" data-keep-search>
        @foreach ([
            ['', $stats['total'], 'Total Produk', 'text-[var(--color-text)]'],
            ['low', $stats['low'], 'Stok Rendah', 'text-[var(--color-warning)]'],
            ['empty', $stats['empty'], 'Stok Habis', 'text-[var(--color-danger)]'],
        ] as [$value, $count, $label, $tone])
            <a href="{{ route('products.index', array_filter(['q' => $search, 'category' => $categoryFilter, 'stock' => $value])) }}"
               aria-current="{{ $stockFilter === $value ? 'true' : 'false' }}"
               @class([
                   'rounded-[var(--radius-md)] border px-2 py-2.5 text-center transition active:scale-[0.98]',
                   'border-[var(--color-primary-600)] bg-[var(--color-primary-50)]' => $stockFilter === $value,
                   'border-[var(--color-border)] bg-[var(--color-surface)]' => $stockFilter !== $value,
               ])>
                <span class="block text-lg font-bold tabular-nums {{ $tone }}">{{ $count }}</span>
                <span class="block text-xs text-[var(--color-text-muted)]">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Chip filter kategori --}}
    <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 motion-safe:scroll-smooth [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-keep-search>
        <a href="{{ route('products.index', array_filter(['q' => $search, 'stock' => $stockFilter])) }}"
           aria-current="{{ $categoryFilter === 0 ? 'page' : 'false' }}"
           @class([
               'shrink-0 whitespace-nowrap rounded-[var(--radius-pill)] px-3.5 py-2 text-xs font-medium transition',
               'bg-[var(--color-primary-600)] text-white' => $categoryFilter === 0,
               'border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]' => $categoryFilter !== 0,
           ])>
            Semua ({{ $stats['total'] }})
        </a>

        @foreach ($categories as $category)
            <a href="{{ route('products.index', array_filter(['q' => $search, 'category' => $category->id, 'stock' => $stockFilter])) }}"
               aria-current="{{ $categoryFilter === $category->id ? 'page' : 'false' }}"
               @class([
                   'inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-[var(--radius-pill)] px-3.5 py-2 text-xs font-medium transition',
                   'bg-[var(--color-primary-600)] text-white' => $categoryFilter === $category->id,
                   'border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]' => $categoryFilter !== $category->id,
               ])>
                <x-category-icon :name="$category->icon" class="h-3.5 w-3.5" />
                {{ $category->name }} ({{ $perCategory[$category->id] ?? 0 }})
            </a>
        @endforeach
    </div>

    @if ($products->isEmpty())
        <x-empty-state class="mt-4" :icon="$search !== '' || $categoryFilter > 0 || $stockFilter !== '' ? 'search' : 'box'" :title="$search !== '' || $categoryFilter > 0 || $stockFilter !== '' ? 'Produk tidak ditemukan' : 'Belum ada produk'" :text="$search !== '' || $categoryFilter > 0 || $stockFilter !== '' ? 'Coba kata kunci atau kategori lain.' : 'Tambahkan produk agar bisa dijual di layar Kasir.'">
            @if ($search !== '' || $categoryFilter > 0 || $stockFilter !== '')
                <a href="{{ route('products.index') }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-50)] text-[var(--color-primary-700)]">Hapus Filter</a>
            @else
                <button type="button" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-600)] text-white" data-product-modal-open="create">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                    Tambah Produk
                </button>
            @endif
        </x-empty-state>
    @else
        @php $isFiltered = $search !== '' || $categoryFilter > 0 || $stockFilter !== ''; @endphp

        <div class="mt-1 flex min-h-11 items-center justify-between">
            <button type="button" class="min-h-11 text-sm font-semibold text-[var(--color-primary-600)]" aria-pressed="false" data-select-toggle>Pilih</button>
            @if ($isFiltered)
                <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[var(--color-primary-600)]">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                    Hapus filter
                </a>
            @endif
        </div>

        {{-- Bar aksi mode pilih; menempel di bawah header. --}}
        <div class="sticky top-[calc(env(safe-area-inset-top)+3.5rem)] z-10 -mx-4 mb-2 hidden flex-col gap-2 border-b border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-2" data-select-bar>
            <div class="flex items-center gap-2">
                <button type="button" class="h-11 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm font-semibold" data-select-all>Pilih Semua</button>
                <form method="POST" action="{{ route('products.destroy-many') }}" class="min-w-0 flex-1" data-select-form data-confirm="" data-confirm-title="Hapus Produk Terpilih?" data-confirm-button="Hapus">
                    @csrf
                    @method('DELETE')
                    <div data-select-inputs></div>
                    <button type="submit" class="h-11 w-full rounded-[var(--radius-md)] bg-[var(--color-danger)] text-sm font-semibold text-white disabled:opacity-50" disabled data-select-submit>Hapus (0)</button>
                </form>
            </div>
            <form method="POST" action="{{ route('products.destroy-many') }}" data-confirm="Semua {{ $stats['total'] }} produk akan dihapus, termasuk yang tidak tampil karena filter. Tindakan ini tidak bisa dibatalkan." data-confirm-title="Hapus Semua Produk?" data-confirm-button="Hapus Semua">
                @csrf
                @method('DELETE')
                <input type="hidden" name="all" value="1">
                <button type="submit" class="min-h-11 w-full text-sm font-semibold text-[var(--color-danger)]">Hapus Semua Produk ({{ $stats['total'] }})</button>
            </form>
        </div>

        <p class="hidden py-10 text-center text-sm text-[var(--color-text-muted)]" role="status" data-search-empty>Produk tidak ditemukan.</p>

        <ul class="group flex flex-col gap-2.5" data-select-list>
            @foreach ($products as $product)
                @php $status = $product->stockStatus(); @endphp
                <li>
                    {{-- Seluruh kartu membuka form edit; Hapus ada di dalam form. --}}
                    <button type="button"
                        @class([
                            'group/card flex w-full items-start gap-3 aria-pressed:border-[var(--color-primary-600)] aria-pressed:ring-2 aria-pressed:ring-[var(--color-primary-200)] rounded-[var(--radius-lg)] border border-[var(--color-border)] p-3 text-left shadow-[var(--shadow-card)] transition hover:border-[var(--color-primary-200)] focus-visible:outline-2 focus-visible:outline-[var(--color-primary-500)] active:scale-[0.99]',
                            'bg-[var(--color-surface)]' => $product->is_active,
                            'bg-[var(--color-bg)]' => ! $product->is_active,
                        ])
                        aria-label="Edit {{ $product->name }}"
                        data-product-id="{{ $product->id }}"
                        data-product-delete-url="{{ route('products.destroy', $product) }}"
                            data-product-modal-open="edit"
                            data-product-name="{{ $product->name }}"
                            data-product-price="{{ (float) $product->price }}"
                            data-product-cost="{{ $product->cost_price !== null ? (float) $product->cost_price : '' }}"
                            data-product-category="{{ $product->category_id }}"
                            data-product-unit="{{ $product->unit }}"
                            data-product-manage-stock="{{ $product->manage_stock ? '1' : '0' }}"
                            data-product-stock="{{ $product->stock }}"
                            data-product-min-stock="{{ $product->min_stock }}"
                            data-product-priority="{{ $product->is_priority ? '1' : '0' }}"
                            data-product-active="{{ $product->is_active ? '1' : '0' }}"
                            data-product-description="{{ $product->description }}"
                            data-product-image="{{ $product->image_path ? Storage::disk('public')->url($product->image_path) : '' }}"
                            data-product-stock-url="{{ route('products.stock.adjust', $product) }}"
                            data-product-history-url="{{ route('products.stock.index', $product) }}"
                            data-product-action="{{ route('products.update', $product) }}"
                            data-product-variants="{{ json_encode($product->variants->map(fn ($variant) => ['id' => $variant->id, 'name' => $variant->name, 'is_required' => $variant->is_required, 'allow_multiple' => $variant->allow_multiple, 'price_mode' => $variant->price_mode, 'options' => $variant->options->map(fn ($option) => ['label' => $option->label, 'price' => (float) $option->price, 'cost_price' => $option->cost_price !== null ? (float) $option->cost_price : '', 'stock' => $option->stock, 'expired_at' => $option->expired_at?->format('Y-m-d') ?? ''])->values()->all()])->values()->all()) }}">
                        <span class="hidden h-6 w-6 shrink-0 place-items-center self-center rounded-full border border-[var(--color-border)] text-transparent group-data-[selecting]:grid group-aria-pressed/card:border-[var(--color-primary-600)] group-aria-pressed/card:bg-[var(--color-primary-600)] group-aria-pressed/card:text-white" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                        </span>
                        <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-sm font-semibold text-[var(--color-primary-600)]">
                            @if ($product->image_path)
                                <img src="{{ Storage::disk('public')->url($product->image_path) }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                {{ mb_strtoupper(mb_substr($product->name, 0, 2)) }}
                            @endif
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 text-sm font-semibold leading-snug">{{ $product->name }}</span>
                            <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">
                                {{ $product->category?->name ?? 'Tanpa kategori' }}@if ($product->variants->isNotEmpty()), {{ $product->variants->count() }} varian @endif
                            </span>
                            <span class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span class="mr-auto text-sm font-bold tabular-nums">{{ 'Rp'.number_format((float) $product->price, 0, ',', '.') }}</span>
                                @if ($product->is_priority)
                                    <span class="shrink-0 whitespace-nowrap rounded-[var(--radius-pill)] px-2 py-0.5 text-[11px] font-semibold leading-4 bg-[var(--color-primary-50)] text-[var(--color-primary-700)]">Prioritas</span>
                                @endif
                                @unless ($product->is_active)
                                    <span class="shrink-0 whitespace-nowrap rounded-[var(--radius-pill)] px-2 py-0.5 text-[11px] font-semibold leading-4 bg-[var(--color-border)] text-[var(--color-text-muted)]">Nonaktif</span>
                                @endunless
                                @php $stockQty = $product->displayStock(); @endphp
                                @switch($status)
                                @case('unlimited')
                                <span class="whitespace-nowrap rounded-[var(--radius-pill)] bg-[var(--color-primary-50)] px-2 py-0.5 text-[11px] font-semibold leading-4 text-[var(--color-primary-700)]">Stok tak terbatas</span>
                                @break
                                @case('empty')
                                <span class="whitespace-nowrap rounded-[var(--radius-pill)] bg-[var(--color-danger-bg)] px-2 py-0.5 text-[11px] font-semibold leading-4 text-[var(--color-danger)]">Stok habis (0 {{ $product->unit }})</span>
                                @break
                                @case('low')
                                <span class="whitespace-nowrap rounded-[var(--radius-pill)] bg-[var(--color-warning-bg)] px-2 py-0.5 text-[11px] font-semibold leading-4 text-[var(--color-warning)]">Stok menipis ({{ $stockQty }} {{ $product->unit }})</span>
                                @break
                                @default
                                <span class="whitespace-nowrap rounded-[var(--radius-pill)] bg-[var(--color-success-bg)] px-2 py-0.5 text-[11px] font-semibold leading-4 text-[var(--color-success)]">Tersedia ({{ $stockQty }} {{ $product->unit }})</span>
                                @endswitch
                            </span>
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Bottom sheet: Tambah / Edit Produk --}}
    @include('products.partials.excel-panel')

    <div class="fixed inset-0 z-50 {{ $errors->any() && ! $errors->has('file') ? '' : 'hidden' }}" data-product-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-product-modal-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] px-4" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
            <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
                <h2 id="product-modal-title" class="text-base font-semibold" data-product-modal-title>{{ $editing ? 'Edit Produk' : 'Tambah Produk' }}</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-product-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ $editing ? route('products.update', $editing) : route('products.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate data-product-modal-form data-create-action="{{ route('products.store') }}" data-category-create-url="{{ route('categories.store') }}">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" data-product-modal-method>
                <input type="hidden" name="product_id" value="{{ $editing?->id }}">

                {{-- Ringkasan di atas: error pada opsi varian letaknya jauh di bawah dan mudah terlewat. --}}
                @if ($errors->any())
                    <div class="rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] px-3.5 py-2.5 text-sm text-[var(--color-danger)]" role="alert" data-product-form-errors>
                        <p class="font-semibold">Produk belum tersimpan.</p>
                        @foreach (array_unique($errors->all()) as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif

                <div>
                    <label for="product-name" class="mb-1.5 block text-[13px] font-medium">Nama Produk <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="product-name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama produk" required maxlength="160" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('name')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="product-category" class="mb-1.5 block text-[13px] font-medium">Kategori <span class="text-[var(--color-danger)]">*</span></label>
                    <div class="flex items-center gap-2">
                        <select id="product-category" name="category_id" required class="h-12 min-w-0 flex-1 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-3 pr-10 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                            <option value="">Pilih Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>

                        <button type="button"
                            class="grid h-12 w-12 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-[var(--color-primary-600)] ring-1 ring-[var(--color-primary-200)] transition hover:bg-[var(--color-primary-100)] active:scale-95"
                            aria-label="Tambah kategori baru"
                            title="Tambah Kategori Baru"
                            data-category-quick-add-toggle>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                        </button>
                    </div>
                    @error('category_id')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="product-price" class="mb-1.5 block text-[13px] font-medium">Harga Jual <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="product-price" name="price" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('price') }}" placeholder="0" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('price')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <label for="product-cost" class="text-[13px] font-medium">Harga Modal (Opsional)</label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-[var(--color-text-muted)]">
                            Kelola Modal
                            <span class="relative inline-flex items-center">
                                <input type="checkbox" name="manage_cost" value="1" class="peer sr-only" data-product-manage-cost @checked(old('manage_cost', '1'))>
                                <span class="h-5 w-9 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                                <span class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white transition peer-checked:translate-x-4"></span>
                            </span>
                        </label>
                    </div>
                    <input id="product-cost" name="cost_price" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('cost_price') }}" placeholder="Untuk menghitung laba" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)] disabled:cursor-not-allowed disabled:bg-[var(--color-bg)] disabled:opacity-60">
                    <p class="mt-1.5 text-xs text-[var(--color-text-muted)]" data-product-cost-off-hint hidden>Aktifkan Kelola Modal untuk mencatat harga modal produk.</p>
                    @error('cost_price')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="product-unit" class="mb-1.5 block text-[13px] font-medium">Satuan <span class="text-[var(--color-danger)]">*</span></label>
                    <select id="product-unit" name="unit" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-3 pr-10 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                        @foreach ($units as $unit)
                            <option value="{{ $unit }}" @selected(old('unit', 'pcs') === $unit)>{{ ucfirst($unit) }}</option>
                        @endforeach
                    </select>
                    @error('unit')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <p class="text-[13px] font-medium">Manajemen Stok <span class="text-[var(--color-danger)]">*</span></p>
                        <label class="inline-flex items-center gap-2 text-xs text-[var(--color-text-muted)]">
                            Tak Terbatas
                            <span class="relative inline-flex items-center">
                                <input type="checkbox" name="unlimited_stock" value="1" class="peer sr-only" data-product-unlimited-stock @checked(old('unlimited_stock'))>
                                <span class="h-5 w-9 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                                <span class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white transition peer-checked:translate-x-4"></span>
                            </span>
                        </label>
                    </div>
                    <input type="hidden" name="manage_stock" value="{{ old('manage_stock', '1') ? '1' : '0' }}" data-product-manage-stock>

                    <div class="grid grid-cols-2 gap-3" data-product-stock-fields>
                        <div>
                            <label for="product-stock" class="mb-1.5 block text-xs text-[var(--color-text-muted)]" data-product-stock-label>Stok Awal</label>
                            <input id="product-stock" name="stock" @readonly($editing) type="number" inputmode="numeric" min="0" max="1000000" step="1" value="{{ old('stock', 0) }}" placeholder="Maks. 1.000.000" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)] disabled:cursor-not-allowed disabled:bg-[var(--color-bg)] disabled:opacity-60">
                        </div>
                        <div>
                            <label for="product-min-stock" class="mb-1.5 block text-xs text-[var(--color-text-muted)]">Stok Minimum</label>
                            <input id="product-min-stock" name="min_stock" type="number" inputmode="numeric" min="0" max="1000000" step="1" value="{{ old('min_stock', 0) }}" placeholder="Maks. 1.000.000" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)] disabled:cursor-not-allowed disabled:bg-[var(--color-bg)] disabled:opacity-60">
                        </div>
                    </div>
                    @error('stock')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                    @error('min_stock')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-xs text-[var(--color-text-muted)]" data-product-stock-variant-note hidden>Stok produk dikelola per opsi varian di bawah.</p>

                    <div class="mt-2 grid grid-cols-2 gap-2.5" data-product-stock-actions @unless ($editing) hidden @endunless>
                        <a href="{{ $editing ? route('products.stock.adjust', $editing) : '#' }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-sm font-medium text-[var(--color-primary-700)]" data-product-stock-adjust>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4v16"/><path d="m4 7 3-3 3 3"/><path d="M17 20V4"/><path d="m14 17 3 3 3-3"/></svg>
                            Sesuaikan Stok
                        </a>
                        <a href="{{ $editing ? route('products.stock.index', $editing) : '#' }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-surface)] text-sm font-medium text-[var(--color-text)] ring-1 ring-[var(--color-border)]" data-product-stock-history>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            Riwayat
                        </a>
                    </div>
                </div>

                <div class="rounded-[var(--radius-md)] border border-[var(--color-border)]">
                    <x-settings.toggle name="has_variants" label="Produk Memiliki Varian" desc="Misalnya ukuran, volume, atau warna" :checked="old('has_variants')" data-product-has-variants />
                </div>

                @php
                    $oldVariants = old('variants');
                    $initialVariants = is_array($oldVariants) && count($oldVariants) > 0 ? array_values($oldVariants) : [];
                @endphp
                <div class="flex flex-col gap-3 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] p-3 {{ old('has_variants') ? '' : 'hidden' }}" data-product-variant-section>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold">Varian Produk</p>
                            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Stok dikelola per opsi varian, bukan stok produk.</p>
                        </div>
                    </div>

                    @if ($errors->has('variants') || $errors->has('has_variants'))
                        <div class="rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] px-3.5 py-2.5 text-xs text-[var(--color-danger)]" role="alert">
                            <p>{{ $errors->first('variants') ?: $errors->first('has_variants') }}</p>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3" data-product-variants-list>
                        @foreach ($initialVariants as $variantData)
                            @include('products.partials.variant-fields', ['v' => $variantData])
                        @endforeach
                    </div>

                    <button type="button" class="flex h-11 w-full items-center justify-center gap-2 rounded-[var(--radius-md)] border border-dashed border-[var(--color-primary-500)] text-sm font-medium text-[var(--color-primary-600)]" data-product-variant-add>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                        Tambah Varian
                    </button>
                </div>

                <template data-product-variant-template>
                    @include('products.partials.variant-fields', ['v' => ['options' => [[]]]])
                </template>

                <template data-option-template>
                    @include('products.partials.variant-option-fields', ['option' => []])
                </template>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Foto Produk</p>
                    <label class="flex cursor-pointer items-center gap-3.5 rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] p-3 has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-[var(--color-primary-200)]">
                        <img @if ($editing?->image_path) src="{{ Storage::disk('public')->url($editing->image_path) }}" @endif alt="" @class(['h-16 w-16 shrink-0 rounded-[var(--radius-sm)] object-cover', 'hidden' => ! $editing?->image_path]) data-product-image-preview>
                        <span @class(['grid h-16 w-16 shrink-0 place-items-center rounded-[var(--radius-sm)] bg-[var(--color-bg)] text-[var(--color-text-muted)]', 'hidden' => $editing?->image_path]) data-product-image-placeholder>
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v12H4V8Z"/><circle cx="12" cy="14" r="3.5"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-[var(--color-primary-700)]">Pilih foto</span>
                            <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Dari galeri atau kamera, maksimal 2 MB</span>
                        </span>
                        <input id="product-image" name="image" type="file" accept="image/*" class="sr-only" data-product-image-input>
                    </label>
                    @error('image')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="product-description" class="mb-1.5 block text-[13px] font-medium">Deskripsi (Opsional)</label>
                    <textarea id="product-description" name="description" rows="2" placeholder="Masukkan deskripsi produk" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="divide-y divide-[var(--color-border)] rounded-[var(--radius-md)] border border-[var(--color-border)]">
                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <x-settings.toggle name="is_active" label="Produk Aktif" desc="Tampil di layar Kasir" :checked="old('is_active', '1')" />
                    </div>
                    <div>
                        <input type="hidden" name="is_priority" value="0">
                        <x-settings.toggle name="is_priority" label="Produk Prioritas" desc="Muncul di urutan awal" :checked="old('is_priority')" />
                    </div>
                </div>

                <button type="submit" form="product-delete-form" @class(['h-11 text-sm font-semibold text-[var(--color-danger)]', 'hidden' => ! $editing]) data-product-delete>
                    Hapus Produk
                </button>

                <div class="sticky bottom-0 -mx-4 border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+12px)]">
                    <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-product-modal-submit data-loading-text="Menyimpan...">
                        {{ $editing ? 'Perbarui Produk' : 'Simpan Produk' }}
                    </button>
                </div>
            </form>

            <form id="product-delete-form" method="POST" action="{{ $editing ? route('products.destroy', $editing) : '' }}"
                data-confirm="{{ $editing?->name }} akan dihapus dari daftar produk. Tindakan ini tidak bisa dibatalkan."
                data-confirm-title="Hapus Produk?"
                data-confirm-button="Hapus">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>

    {{-- Drawer: tambah kategori cepat dari form produk (di atas bottom sheet produk). --}}
    <div class="fixed inset-0 z-[60] hidden" data-category-quick-add>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-category-quick-add-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="category-quick-add-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="category-quick-add-title" class="text-base font-semibold">Tambah Kategori</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-category-quick-add-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <div class="flex flex-col gap-4">
                <div>
                    <label for="quick-category-name" class="mb-1.5 block text-[13px] font-medium">Nama Kategori <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="quick-category-name" type="text" placeholder="Masukkan nama kategori" maxlength="100" autocomplete="off" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-category-quick-add-input>
                    <p class="mt-1 hidden text-xs text-[var(--color-danger)]" role="alert" data-category-quick-add-error></p>
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Ikon Kategori</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Models\Category::ICONS as $icon)
                            <label class="grid h-12 w-12 cursor-pointer place-items-center rounded-full border border-[var(--color-border)] text-[var(--color-text-muted)] has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-600)]">
                                <input type="radio" name="quick_icon" value="{{ $icon }}" class="sr-only" data-category-quick-add-icon @checked($icon === 'tag')>
                                <x-category-icon :name="$icon" class="h-5 w-5" />
                                <span class="sr-only">{{ $icon }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-3">
                    <div class="min-w-0">
                        <p class="text-[13px] font-medium">Kategori Prioritas</p>
                        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Tampilkan kategori ini di urutan awal</p>
                    </div>
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" class="peer sr-only" data-category-quick-add-priority>
                        <span class="h-6 w-11 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-5"></span>
                    </label>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-3">
                    <div class="min-w-0">
                        <p class="text-[13px] font-medium">Tampilkan Kategori</p>
                        <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Kategori akan muncul di daftar filter produk</p>
                    </div>
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" class="peer sr-only" checked data-category-quick-add-visible>
                        <span class="h-6 w-11 rounded-full bg-[var(--color-border)] transition peer-checked:bg-[var(--color-primary-600)]"></span>
                        <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition peer-checked:translate-x-5"></span>
                    </label>
                </div>

                <button type="button" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99] disabled:opacity-60" data-category-quick-add-save data-loading-text="Menyimpan...">
                    Simpan Kategori
                </button>
            </div>
        </div>
    </div>
@endsection
