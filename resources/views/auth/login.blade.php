@extends('layouts.auth')

@section('title', 'Masuk — Y-POS')

@section('content')
    <div class="flex flex-col items-center text-center">
        <div class="grid h-16 w-16 place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-lg font-bold tracking-tight text-white" aria-hidden="true">
            YP
        </div>
        <h1 class="mt-4 text-2xl font-bold">Selamat Datang</h1>
        <p class="mt-1.5 text-sm text-[var(--color-text-muted)]">
            Masuk untuk mengelola bisnis Anda.
        </p>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-3.5 py-2.5 text-sm text-[var(--color-primary-700)]" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 flex flex-col gap-4" novalidate>
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-medium">Email</label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border @error('email') border-[var(--color-danger)] @else border-[var(--color-border)] @enderror bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
            </div>
            @error('email')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-[13px] font-medium">Password</label>
            <div class="flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border @error('password') border-[var(--color-danger)] @else border-[var(--color-border)] @enderror bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]">
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password" class="h-full w-full bg-transparent text-sm outline-none placeholder:text-[var(--color-text-faint)]">
                <button type="button" class="grid h-8 w-8 shrink-0 place-items-center text-[var(--color-text-muted)]" data-toggle-password="password" aria-label="Tampilkan password">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
            <div class="mt-2 text-right">
                <a href="#" class="text-[13px] font-medium text-[var(--color-primary-600)] hover:underline">Lupa Password?</a>
            </div>
        </div>

        <button type="submit" class="mt-2 inline-flex h-12 w-full items-center justify-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Memproses...">
            Masuk
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-[var(--color-text-muted)]">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-medium text-[var(--color-primary-600)] hover:underline">Daftar Sekarang</a>
    </p>
@endsection
