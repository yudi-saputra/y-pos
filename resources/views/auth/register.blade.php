@extends('layouts.auth')

@section('title', 'Daftar Akun — Y-POS')

@section('content')
    <div class="flex flex-col items-center text-center">
        <div class="grid h-16 w-16 place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-lg font-bold tracking-tight text-white" aria-hidden="true">
            YP
        </div>
        <h1 class="mt-4 text-2xl font-bold">Buat Akun Y-POS</h1>
        <p class="mt-1.5 text-sm text-[var(--color-text-muted)]">
            Daftarkan bisnis Anda untuk menyimpan data di cloud dan tetap bisa digunakan secara offline.
        </p>
    </div>

    @if (session('error'))
        <div class="mt-4 rounded-[var(--radius-md)] bg-[var(--color-danger-bg,#FEE2E2)] px-3.5 py-2.5 text-sm text-[var(--color-danger)]" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 flex flex-col gap-4" novalidate>
        @csrf

        <div>
            <label for="name" class="mb-1.5 block text-[13px] font-medium">Nama Lengkap / Bisnis <span class="text-[var(--color-danger)]">*</span></label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border @error('name') border-[var(--color-danger)] @else border-[var(--color-border)] @enderror bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Nama Anda atau Bisnis" required autocomplete="name" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
            </div>
            @error('name')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-medium">Email <span class="text-[var(--color-danger)]">*</span></label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border @error('email') border-[var(--color-danger)] @else border-[var(--color-border)] @enderror bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="contoh@email.com" required autocomplete="email" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
            </div>
            @error('email')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-[13px] font-medium">Password <span class="text-[var(--color-danger)]">*</span></label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border @error('password') border-[var(--color-danger)] @else border-[var(--color-border)] @enderror bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" placeholder="Minimal 6 karakter" required autocomplete="new-password" minlength="6" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
                <button type="button" class="grid h-8 w-8 shrink-0 place-items-center text-[var(--color-text-muted)]" data-toggle-password="password" aria-label="Tampilkan password">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-[13px] font-medium">Konfirmasi Password <span class="text-[var(--color-danger)]">*</span></label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi password" required autocomplete="new-password" minlength="6" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
                <button type="button" class="grid h-8 w-8 shrink-0 place-items-center text-[var(--color-text-muted)]" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi password">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        </div>

        <div>
            <label for="phone" class="mb-1.5 block text-[13px] font-medium">WhatsApp (Opsional)</label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-success)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 21l2.2-5.3A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8.5 9.5c.6 2.4 2.6 4.4 5 5l1-1.5 2 1-1 1.5c-3.5-.5-6.5-3.5-7-7l1.5-1 1 2-1.5 1Z"/></svg>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="08123456789" autocomplete="tel" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
            </div>
            @error('phone')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Memproses...">
            Daftar
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-[var(--color-text-muted)]">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-medium text-[var(--color-primary-600)] hover:underline">Masuk disini</a>
    </p>
@endsection
