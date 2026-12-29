@extends('layouts.app')

@section('title', 'Kelola QRIS')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))

@section('content')
    <x-settings.status />

    {{-- Status QRIS --}}
    <div class="mb-4 flex items-start justify-between gap-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)]">
        <div class="min-w-0">
            <p class="text-sm font-semibold">Status QRIS</p>
            <p class="mt-1 text-xs text-[var(--color-text-muted)]">
                {{ ! $qris->image_path ? 'Belum ada QRIS. Unggah gambarnya di bawah.' : ($qris->is_active ? 'QRIS siap dipakai saat checkout' : 'Gambar sudah ada. Nyalakan Aktifkan QRIS.') }}
            </p>
        </div>
        <span @class([
            'shrink-0 rounded-[var(--radius-pill)] px-3 py-1 text-xs font-semibold',
            'bg-[var(--color-success-bg)] text-[var(--color-success)]' => $qris->is_active && $qris->image_path,
            'bg-[var(--color-bg)] text-[var(--color-text-muted)]' => ! ($qris->is_active && $qris->image_path),
        ])>
            {{ $qris->is_active && $qris->image_path ? 'Aktif' : 'Belum Aktif' }}
        </span>
    </div>

    <form method="POST" action="{{ route('settings.qris.update') }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="merchant_name" class="mb-1.5 block text-[13px] font-medium">Nama Merchant</label>
            <input id="merchant_name" name="merchant_name" type="text" value="{{ old('merchant_name', $qris->merchant_name) }}" maxlength="160" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]">
            @error('merchant_name')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <x-settings.image-input
            name="image"
            label="Gambar QRIS"
            alt="Gambar QRIS"
            :url="$qris->image_path ? Storage::disk('public')->url($qris->image_path) : null"
            empty-title="Unggah gambar QRIS"
            filled-title="Ganti gambar QRIS"
            hint="Ambil dari aplikasi bank atau penyedia pembayaran. Maksimal 2 MB."
        />

        <div class="rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)]">
            <x-settings.toggle name="is_active" label="Aktifkan QRIS" desc="Tampilkan pilihan QRIS di checkout" :checked="old('is_active', $qris->is_active)" />
        </div>

        <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Menyimpan...">
            Simpan Pengaturan
        </button>
    </form>
@endsection
