@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="text-sm text-[var(--color-text-muted)]">Halaman dummy — app shell & design tokens Y-POS.</p>
        <span class="rounded-[var(--radius-pill)] bg-[var(--color-primary-100)] px-2.5 py-1 text-xs font-medium text-[var(--color-primary-700)]">Dummy</span>
    </div>

    {{-- Placeholder grid produk (Fase 3) --}}
    <div class="grid grid-cols-2 gap-3" data-loading-skeleton>
        @for ($i = 0; $i < 4; $i++)
            <div class="rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]" aria-hidden="true">
                <x-skeleton class="mb-2 aspect-square w-full rounded-[var(--radius-md)]" />
                <x-skeleton class="h-4 w-3/4" />
                <x-skeleton class="mt-1.5 h-3 w-1/2" />
                <x-skeleton class="mt-2 h-4 w-2/5" />
            </div>
        @endfor
    </div>

    <div class="hidden grid grid-cols-2 gap-3" data-loaded-content>
        @foreach (['Skincare', 'Flatshoes', 'Fashion', 'Lainnya'] as $i => $label)
            <div class="rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
                <div class="mb-2 grid aspect-square place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-lg font-semibold text-[var(--color-primary-600)]">
                    {{ strtoupper(substr($label, 0, 2)) }}
                </div>
                <p class="truncate text-sm font-medium">{{ $label }} Produk {{ $i + 1 }}</p>
                <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Stok: 10 pcs</p>
                <p class="mt-1 text-sm font-semibold">Rp{{ number_format(25000 * ($i + 1), 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-5 flex items-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
        <span class="h-2 w-2 rounded-full bg-[var(--color-primary-600)]"></span>
        <span class="text-sm text-[var(--color-text-muted)]">Font Inter, warna utama biru <code class="font-mono text-xs">#1D4ED8</code></span>
    </div>
@endsection
