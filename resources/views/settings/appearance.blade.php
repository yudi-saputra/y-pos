@extends('layouts.app')

@section('title', 'Warna Aplikasi')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))

@section('content')
    <x-settings.status />

    <form method="POST" action="{{ route('settings.appearance.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <fieldset class="overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
            <legend class="sr-only">Warna Aplikasi</legend>
            @foreach ($themes as $key => $theme)
                <label class="flex min-h-14 cursor-pointer items-center gap-3 border-b border-[var(--color-border)] px-3.5 py-3 last:border-b-0">
                    <span class="h-9 w-9 shrink-0 rounded-full" style="background-color: {{ $theme['color'] }}" aria-hidden="true"></span>
                    <span class="flex-1 text-sm font-semibold">{{ $theme['label'] }}</span>
                    <input type="radio" name="theme" value="{{ $key }}" class="h-5 w-5 accent-[var(--color-primary-600)]" @checked($current === $key)>
                </label>
            @endforeach
        </fieldset>
        @error('theme')
            <p class="text-xs text-[var(--color-danger)]">{{ $message }}</p>
        @enderror

        <p class="px-1 text-xs text-[var(--color-text-muted)]">Berlaku untuk semua akun di toko ini. Logo dan ikon ikut berubah. Aplikasi yang sudah terpasang di HP perlu dipasang ulang.</p>

        <button type="submit" class="inline-flex h-12 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white active:scale-[0.99]" data-loading-text="Menyimpan...">Simpan</button>
    </form>
@endsection
