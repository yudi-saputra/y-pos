@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="my-auto sm:rounded-[var(--radius-lg)] sm:border sm:border-[var(--color-border)] sm:bg-[var(--color-surface)] sm:p-8 sm:shadow-[var(--shadow-card)]">
    <div class="flex flex-col items-center text-center">
        <img src="{{ \App\Models\BusinessSetting::iconUrl('logo.svg') }}" alt="" width="56" height="56" class="h-14 w-14">
        <h1 class="mt-3 text-2xl font-bold">Selamat Datang</h1>
        <p class="mt-1 text-sm text-[var(--color-text-muted)]">
            Masuk ke akun Y-POS Anda.
        </p>
    </div>

    <p class="mt-4 hidden rounded-[var(--radius-md)] bg-[var(--color-warning-bg)] px-3.5 py-2.5 text-sm text-[#92400E]" role="status" data-offline-bar>
        Offline. Sambungkan internet untuk masuk.
    </p>

    @if (session('status'))
        <div data-flash class="mt-4 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-3.5 py-2.5 text-sm text-[var(--color-primary-700)]" role="status">
            {{ session('status') }}
        </div>
    @endif

    @error('login')
        <div class="mt-4 flex items-start gap-2.5 rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] px-3.5 py-2.5 text-sm text-[var(--color-danger)]" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>
            <span>{{ $message }}</span>
        </div>
    @enderror

    <form method="POST" action="{{ route('login.store') }}" class="mt-5 flex flex-col gap-4" novalidate>
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-medium">Email</label>
            <div @class([
                'flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]',
                'border-[var(--color-danger)]' => $errors->hasAny(['email', 'login']),
                'border-[var(--color-border)]' => ! $errors->hasAny(['email', 'login']),
            ])>
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" class="h-full w-full min-w-0 bg-transparent text-base outline-none placeholder:text-[var(--color-text-faint)]">
            </div>
            @error('email')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
        </div>

        <div class="relative">
            <label for="password" class="mb-1.5 block text-[13px] font-medium">Password</label>
            <div @class([
                'flex h-12 items-center gap-2.5 rounded-[var(--radius-md)] border bg-[var(--color-surface)] px-3.5 focus-within:border-[var(--color-primary-500)] focus-within:ring-3 focus-within:ring-[var(--color-primary-100)]',
                'border-[var(--color-danger)]' => $errors->hasAny(['password', 'login']),
                'border-[var(--color-border)]' => ! $errors->hasAny(['password', 'login']),
            ])>
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password" enterkeyhint="go" @if ($errors->has('login')) autofocus @endif class="h-full w-full min-w-0 bg-transparent text-base outline-none placeholder:text-[var(--color-text-faint)]">
                <button type="button" class="-mr-2.5 grid h-11 w-11 shrink-0 place-items-center rounded-[var(--radius-md)] text-[var(--color-text-muted)]" data-toggle-password="password" aria-label="Tampilkan password">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
            @enderror
            <a href="{{ route('password.request') }}" class="absolute -top-2.5 right-0 py-2.5 text-[13px] leading-5 font-medium text-[var(--color-primary-600)] hover:underline">Lupa Password?</a>
        </div>

        {{-- Default aktif: sesi yang habis membuat penjualan offline tidak terkirim. --}}
        <label class="flex min-h-11 items-center gap-2.5 text-sm">
            <input type="checkbox" name="remember" value="1" class="h-5 w-5 accent-[var(--color-primary-600)]" @checked(! old('email') || old('remember'))>
            Tetap masuk di perangkat ini
        </label>

        <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Memproses...">
            Masuk
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-[var(--color-text-muted)]">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-medium text-[var(--color-primary-600)] hover:underline">Daftar Sekarang</a>
    </p>
    </div>
@endsection
