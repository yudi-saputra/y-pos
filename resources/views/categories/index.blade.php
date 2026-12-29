@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))
@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] px-3.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-category-modal-open="create">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Tambah
    </button>
@endsection

@section('content')
    <x-settings.status />

    {{-- Ringkasan sekaligus filter. --}}
    <nav class="grid grid-cols-3 gap-2" aria-label="Filter kategori">
        @foreach ([
            ['', $stats['total'], 'Total Kategori', 'text-[var(--color-text)]'],
            ['visible', $stats['visible'], 'Terlihat', 'text-[var(--color-success)]'],
            ['hidden', $stats['hidden'], 'Tersembunyi', 'text-[var(--color-text-muted)]'],
        ] as [$value, $count, $label, $tone])
            <a href="{{ route('categories.index', array_filter(['show' => $value])) }}"
               aria-current="{{ $show === $value ? 'true' : 'false' }}"
               @class([
                   'rounded-[var(--radius-md)] border px-2 py-2.5 text-center transition active:scale-[0.98]',
                   'border-[var(--color-primary-600)] bg-[var(--color-primary-50)]' => $show === $value,
                   'border-[var(--color-border)] bg-[var(--color-surface)]' => $show !== $value,
               ])>
                <span class="block text-lg font-bold tabular-nums {{ $tone }}">{{ $count }}</span>
                <span class="block text-xs text-[var(--color-text-muted)]">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    @if ($categories->isEmpty())
        <x-empty-state class="mt-3" icon="tag" :title="$show === '' ? 'Belum ada kategori' : 'Tidak ada kategori di sini'" :text="$show === '' ? 'Tambahkan kategori agar produk mudah dikelompokkan.' : 'Ketuk Total Kategori untuk melihat semua.'" />
    @else
        <ul class="mt-3 flex flex-col gap-2.5">
            @foreach ($categories as $category)
                @php $used = $productCounts[$category->id] ?? 0; @endphp
                <li class="flex items-center rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] pr-3 shadow-[var(--shadow-card)]">
                    {{-- Ketuk kartu untuk edit; Hapus ada di dalam form. --}}
                    <button type="button"
                        class="flex min-w-0 flex-1 items-center gap-3 rounded-[var(--radius-lg)] p-3 text-left focus-visible:outline-2 focus-visible:outline-[var(--color-primary-500)] active:scale-[0.99]"
                        aria-label="Edit {{ $category->name }}"
                        data-category-modal-open="edit"
                        data-category-id="{{ $category->id }}"
                        data-category-name="{{ $category->name }}"
                        data-category-icon="{{ $category->icon }}"
                        data-category-priority="{{ $category->priority > 0 ? '1' : '0' }}"
                        data-category-visible="{{ $category->is_visible ? '1' : '0' }}"
                        data-category-products="{{ $used }}"
                        data-category-action="{{ route('categories.update', $category) }}"
                        data-category-delete-url="{{ route('categories.destroy', $category) }}">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[var(--color-primary-50)] text-[var(--color-primary-600)]">
                            <x-category-icon :name="$category->icon" class="h-6 w-6" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 text-sm font-semibold leading-snug">{{ $category->name }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-[var(--color-text-muted)]">
                                {{ $used }} produk
                                @if ($category->priority > 0)
                                    <span class="rounded-[var(--radius-pill)] bg-[var(--color-primary-50)] px-2 py-0.5 text-[11px] font-semibold leading-4 text-[var(--color-primary-700)]">Prioritas</span>
                                @endif
                            </span>
                        </span>
                    </button>

                    <form method="POST" action="{{ route('categories.toggle', $category) }}" class="shrink-0">
                        @csrf
                        <button type="submit" role="switch" aria-checked="{{ $category->is_visible ? 'true' : 'false' }}" aria-label="Tampilkan {{ $category->name }}" class="flex min-h-11 w-16 flex-col items-center justify-center gap-1">
                            <span class="relative h-6 w-11 rounded-full transition {{ $category->is_visible ? 'bg-[var(--color-primary-600)]' : 'bg-[var(--color-text-faint)]' }}">
                                <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white transition {{ $category->is_visible ? 'left-[22px]' : 'left-0.5' }}"></span>
                            </span>
                            <span class="text-[11px] text-[var(--color-text-muted)]">{{ $category->is_visible ? 'Terlihat' : 'Tersembunyi' }}</span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Bottom sheet: Tambah / Edit Kategori --}}
    <div class="fixed inset-0 z-50 {{ $errors->any() ? '' : 'hidden' }}" data-category-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-category-modal-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[92vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] px-4" role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
            <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
                <h2 id="category-modal-title" class="text-base font-semibold" data-category-modal-title>{{ $editing ? 'Edit Kategori' : 'Tambah Kategori' }}</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-category-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ $editing ? route('categories.update', $editing) : route('categories.store') }}" class="flex flex-col gap-4" novalidate data-category-modal-form data-create-action="{{ route('categories.store') }}">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" data-category-modal-method>
                <input type="hidden" name="category_id" value="{{ $editing?->id }}">

                <div>
                    <label for="category-name" class="mb-1.5 block text-[13px] font-medium">Nama Kategori <span class="text-[var(--color-danger)]">*</span></label>
                    <input id="category-name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama kategori" required maxlength="100" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
                    @error('name')
                        <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-medium">Ikon Kategori</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($icons as $icon)
                            <label class="grid h-12 w-12 cursor-pointer place-items-center rounded-full border border-[var(--color-border)] text-[var(--color-text-muted)] has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-50)] has-[:checked]:text-[var(--color-primary-600)]">
                                <input type="radio" name="icon" value="{{ $icon }}" class="sr-only" @checked(old('icon', 'tag') === $icon)>
                                <x-category-icon :name="$icon" class="h-5 w-5" />
                                <span class="sr-only">{{ $icon }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="divide-y divide-[var(--color-border)] rounded-[var(--radius-md)] border border-[var(--color-border)]">
                    <div>
                        <input type="hidden" name="is_visible" value="0">
                        <x-settings.toggle name="is_visible" label="Tampilkan Kategori" desc="Muncul di filter layar Kasir" :checked="old('is_visible', '1')" />
                    </div>
                    <div>
                        <input type="hidden" name="priority" value="0">
                        <x-settings.toggle name="priority" label="Kategori Prioritas" desc="Muncul di urutan awal" :checked="old('priority')" />
                    </div>
                </div>

                <button type="submit" form="category-delete-form" @class(['h-11 text-sm font-semibold text-[var(--color-danger)]', 'hidden' => ! $editing]) data-category-delete>
                    Hapus Kategori
                </button>

                <div class="sticky bottom-0 -mx-4 border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+12px)]">
                    <button type="submit" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-category-modal-submit data-loading-text="Menyimpan...">
                        {{ $editing ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                    </button>
                </div>
            </form>

            <form id="category-delete-form" method="POST" action="{{ $editing ? route('categories.destroy', $editing) : '' }}"
                data-confirm="Kategori {{ $editing?->name }} akan dihapus. {{ ($productCounts[$editing?->id] ?? 0) > 0 ? $productCounts[$editing->id].' produk di dalamnya jadi tanpa kategori.' : 'Tindakan ini tidak bisa dibatalkan.' }}"
                data-confirm-title="Hapus Kategori?"
                data-confirm-button="Hapus">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
@endsection
