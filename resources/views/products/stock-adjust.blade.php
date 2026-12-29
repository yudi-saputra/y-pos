@extends('layouts.app')

@section('title', 'Sesuaikan Stok')
@section('activeTab', 'pengaturan')
@section('back', route('products.index'))

@section('content')
    @if (session('status'))
        <div data-flash class="mb-4 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-3.5 py-2.5 text-sm text-[var(--color-primary-700)]" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-4 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)]">
        <p class="text-sm font-semibold">{{ $product->name }}</p>
        <p class="mt-1 text-xs text-[var(--color-text-muted)]">
            Kategori: {{ $product->category?->name ?? 'Tanpa kategori' }} &bull; Stok saat ini: {{ $product->stock }} {{ $product->unit }}
        </p>
    </div>

    <form method="POST" action="{{ route('products.stock.update', $product) }}" class="flex flex-col gap-4" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="stock" class="mb-1.5 block text-[13px] font-medium">Stok Baru <span class="text-[var(--color-danger)]">*</span></label>
            <input id="stock" name="stock" type="number" inputmode="numeric" min="0" max="1000000" step="1" value="{{ old('stock', $product->stock) }}" required class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
            @error('stock')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
            <p class="mt-1.5 text-xs text-[var(--color-text-muted)]">Isi stok hasil hitung fisik. Selisih dengan stok sekarang dicatat sebagai mutasi.</p>
        </div>

        <div>
            <label for="note" class="mb-1.5 block text-[13px] font-medium">Catatan (Opsional)</label>
            <textarea id="note" name="note" rows="2" maxlength="255" placeholder="Contoh: stok opname bulanan, barang rusak" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">{{ old('note') }}</textarea>
            @error('note')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Menyimpan...">
            Simpan Stok
        </button>

        <a href="{{ route('products.index') }}" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-sm font-semibold text-[var(--color-primary-700)]">
            Batal
        </a>
    </form>
@endsection
