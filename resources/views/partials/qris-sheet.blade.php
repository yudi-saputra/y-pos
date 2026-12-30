{{-- Lembar QRIS penuh dari tombol tengah navbar. Halaman di belakangnya tidak berubah. --}}
@php
    $qris = \App\Models\QrisSetting::query()->first();
    $qrisUrl = $qris?->is_active && $qris->image_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($qris->image_path)
        : null;
@endphp

<div class="fixed inset-0 z-50 hidden flex-col bg-[var(--color-surface)] pb-[env(safe-area-inset-bottom)] pt-[env(safe-area-inset-top)]" role="dialog" aria-modal="true" aria-labelledby="qris-sheet-title" data-qris-sheet>
    <div class="mx-auto flex min-h-0 w-full max-w-md flex-1 flex-col items-center gap-3 overflow-y-auto px-5 py-6 text-center">
        <div class="my-auto flex w-full flex-col items-center gap-3">
            <h2 id="qris-sheet-title" class="text-lg font-bold">Bayar dengan QRIS</h2>

            @if ($qrisUrl)
                @if ($qris->merchant_name)
                    <p class="text-sm font-semibold text-[var(--color-text-muted)]">{{ $qris->merchant_name }}</p>
                @endif

                <img src="{{ $qrisUrl }}" alt="Kode QRIS {{ $qris->merchant_name ?: 'toko' }}" class="max-h-[60dvh] w-full rounded-[var(--radius-md)] bg-white object-contain" data-qris-image>

                <div class="hidden w-full rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-4 py-3" data-qris-total-box>
                    <p class="text-xs text-[var(--color-text-muted)]">Total tagihan</p>
                    <p class="text-2xl font-bold text-[var(--color-primary-700)]" data-qris-total></p>
                </div>
            @elseif (auth()->user()?->isOwner())
                <p class="text-sm text-[var(--color-text-muted)]">Gambar QRIS belum dipasang atau belum diaktifkan.</p>
                <a href="{{ route('settings.qris') }}" class="inline-flex h-11 items-center justify-center rounded-[var(--radius-md)] border border-[var(--color-border)] px-4 text-sm font-semibold text-[var(--color-primary-700)]">Buka Kelola QRIS</a>
            @else
                <p class="text-sm text-[var(--color-text-muted)]">QRIS belum tersedia. Hubungi pemilik toko.</p>
            @endif
        </div>
    </div>

    <div class="mx-auto w-full max-w-md px-5 pb-4 pt-2">
        <button type="button" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white active:scale-[0.99]" data-qris-close>Tutup</button>
    </div>
</div>
