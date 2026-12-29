@extends('layouts.app')

@section('title', 'Riwayat Stok')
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
            Stok saat ini: {{ $product->stock }} {{ $product->unit }} &bull; Stok minimum: {{ $product->min_stock }}
        </p>
    </div>

    <div class="mb-4 flex gap-2">
        <a href="{{ route('products.stock.adjust', $product) }}" class="inline-flex h-11 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)]">
            Sesuaikan Stok
        </a>

        <form method="POST" action="{{ route('products.stock.restock', $product) }}" class="flex flex-1 items-center gap-2">
            @csrf
            <input name="qty" type="number" inputmode="numeric" min="1" placeholder="Qty" required aria-label="Jumlah restok" class="h-11 w-20 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
            <button type="submit" class="inline-flex h-11 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-success-bg)] text-sm font-semibold text-[var(--color-success)]" data-loading-text="Menambah...">
                Restok +
            </button>
        </form>
    </div>

    @if ($movements->isEmpty())
        <x-empty-state icon="box" title="Belum ada mutasi stok" text="Setiap penyesuaian dan penjualan akan tercatat di sini." />
    @else
        <ul class="flex flex-col gap-2.5">
            @foreach ($movements as $movement)
                <li class="rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold">{{ $movement->typeLabel() }}</p>
                            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">
                                {{ $movement->created_at?->format('d/m/Y H:i') }}
                                @if ($movement->user)
                                    &bull; {{ $movement->user->name }}
                                @endif
                            </p>
                            @if ($movement->note)
                                <p class="mt-1 text-xs text-[var(--color-text-muted)]">{{ $movement->note }}</p>
                            @endif
                        </div>

                        <div class="shrink-0 text-right">
                            <p @class([
                                'text-sm font-bold',
                                'text-[var(--color-success)]' => $movement->qty > 0,
                                'text-[var(--color-danger)]' => $movement->qty < 0,
                            ])>
                                {{ $movement->qty > 0 ? '+' : '' }}{{ $movement->qty }} {{ $product->unit }}
                            </p>
                            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">Sisa: {{ $movement->stock_after }}</p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($movements->hasPages())
            <nav class="mt-4 flex items-center justify-between gap-3" aria-label="Navigasi riwayat stok">
                @if ($movements->onFirstPage())
                    <span class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text-faint)] ring-1 ring-[var(--color-border)]" aria-disabled="true">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $movements->previousPageUrl() }}" class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text)] ring-1 ring-[var(--color-border)]" rel="prev">
                        Sebelumnya
                    </a>
                @endif

                <span class="text-xs text-[var(--color-text-muted)]">
                    {{ $movements->firstItem() }}–{{ $movements->lastItem() }} dari {{ $movements->total() }}
                </span>

                @if ($movements->hasMorePages())
                    <a href="{{ $movements->nextPageUrl() }}" class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text)] ring-1 ring-[var(--color-border)]" rel="next">
                        Berikutnya
                    </a>
                @else
                    <span class="inline-flex h-11 items-center rounded-[var(--radius-md)] bg-[var(--color-surface)] px-3.5 text-sm font-medium text-[var(--color-text-faint)] ring-1 ring-[var(--color-border)]" aria-disabled="true">
                        Berikutnya
                    </span>
                @endif
            </nav>
        @endif
    @endif
@endsection
