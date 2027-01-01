{{-- App shell: header + slot + bottom nav (owner 4 tab, kasir 3 tab) --}}
<!DOCTYPE html>
@php $theme = \App\Models\BusinessSetting::themeKey(); @endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ \App\Models\BusinessSetting::THEMES[$theme]['meta'] }}">
    <link rel="icon" href="{{ \App\Models\BusinessSetting::iconUrl('favicon.ico', $theme) }}" sizes="48x48">
    <link rel="icon" href="{{ \App\Models\BusinessSetting::iconUrl('favicon.svg', $theme) }}" type="image/svg+xml">
    <link rel="manifest" href="{{ \App\Models\BusinessSetting::manifestUrl($theme) }}">
    <link rel="apple-touch-icon" href="{{ \App\Models\BusinessSetting::iconUrl('apple-touch-icon.png', $theme) }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Y-POS">
    <meta name="description" content="Y-POS adalah Aplikasi Kasir untuk penjualan dan manage produk atau stok dengan mudah.">
    <title>{{ $__env->hasSection('document_title') ? trim($__env->yieldContent('document_title')) : ($__env->hasSection('title') ? trim($__env->yieldContent('title')).' | Y-POS' : 'Y-POS (Point of Sales)') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @if (auth()->user()?->isOwner()) style="--nav-raise: 1.25rem" @endif class="min-h-screen bg-[var(--color-bg)] text-[var(--color-text)] antialiased" data-kasir-id="{{ auth()->id() }}" data-user-role="{{ auth()->user()?->role }}" data-checkout-url="{{ route('checkout.index') }}" data-receipt-url-template="{{ route('receipt.show', '__INVOICE__') }}" data-storage-url="{{ rtrim(Storage::disk('public')->url(''), '/') }}">
    {{-- Progress bar tipis saat pindah halaman / submit --}}
    <div class="fixed inset-x-0 top-0 z-50 hidden h-0.5 overflow-hidden bg-[var(--color-primary-100)]" data-page-progress role="progressbar" aria-label="Memuat halaman">
        <div class="h-full w-1/3 animate-[page-progress_1s_ease-in-out_infinite] bg-[var(--color-primary-600)]"></div>
    </div>
    @include('partials.page-loader')

    <div class="flex min-h-screen flex-col">
        {{-- Latar & garis header selebar layar; isinya tetap sekolom dengan konten. --}}
        <header class="sticky top-0 z-20 border-b border-[var(--color-border)] bg-[var(--color-surface)] pt-[env(safe-area-inset-top)]">
            <div class="mx-auto flex h-14 w-full max-w-3xl items-center justify-between gap-3 px-4">
                <div class="flex min-w-0 items-center gap-2">
                    @hasSection('back')
                        <a href="@yield('back')" class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-[var(--color-border)] text-[var(--color-text)]" aria-label="Kembali">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    @endif
                    <div class="min-w-0">
                        @php $__title = trim((string) $__env->yieldContent('title', 'Y-POS')); @endphp
                        <h1 class="truncate text-base {{ $__title === 'Y-POS' ? 'font-bold' : 'font-semibold' }}">{{ $__title }}</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    @yield('header_actions')

                    {{-- Halaman dengan tombol Kembali memakai header ringkas: tanpa menu profil. --}}
                    @unless ($__env->hasSection('back') || trim($__env->yieldContent('hide_header_extras')) === '1')
                        @auth
                            @php
                                $user = auth()->user();
                                $words = preg_split('/\s+/', trim((string) $user->name));
                                $initials = collect($words)->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'YP';
                            @endphp
                            <div class="relative" data-account-menu>
                                <button type="button" class="relative grid h-11 w-11 place-items-center rounded-full bg-[var(--color-primary-600)] text-xs font-semibold text-white" aria-label="Akun" aria-haspopup="true" aria-expanded="false" data-account-menu-toggle>
                                    {{ $initials }}

                                    {{-- Indikator online/offline (hijau = online, merah = offline). --}}
                                    <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-[var(--color-surface)] bg-[var(--color-success)]" data-sync-status aria-hidden="true"></span>
                                    <span class="sr-only" data-sync-status-text>Status: Online</span>
                                </button>
                                <div class="absolute right-0 top-full z-40 mt-2 hidden w-56 overflow-hidden rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]" data-account-menu-panel>
                                    <div class="border-b border-[var(--color-border)] px-3.5 py-3">
                                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-[var(--color-text-muted)]">{{ $user->email }}</p>
                                        <p class="mt-1.5 flex items-center gap-1.5 text-[11px] text-[var(--color-text-muted)]">
                                            <span class="h-2 w-2 rounded-full bg-[var(--color-success)]" data-sync-status-dot-menu aria-hidden="true"></span>
                                            <span data-sync-status-text-menu>Online</span>
                                        </p>
                                    </div>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="flex w-full items-center gap-2 px-3.5 py-3 text-left text-sm font-medium text-[var(--color-danger)] hover:bg-[var(--color-danger-bg,#FEE2E2)]">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <span class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-primary-600)] text-xs font-semibold text-white" aria-label="Akun">YP</span>
                        @endauth
                    @endunless
                </div>
            </div>
            <p class="hidden bg-[var(--color-warning-bg)] px-4 py-1.5 text-center text-xs font-medium text-[#92400E]" role="status" data-offline-bar>Offline. Transaksi tetap tersimpan di perangkat.</p>
        </header>

        <main class="mx-auto w-full max-w-3xl flex-1 px-4 py-4 pb-[calc(env(safe-area-inset-bottom)+6rem+var(--nav-raise,0px))]">
            <div class="mb-3 hidden rounded-[var(--radius-md)] border border-[var(--color-danger)] bg-[var(--color-danger-bg)] px-3.5 py-2.5 text-sm" role="alert" data-sync-alert>
                <p data-sync-alert-text></p>
                <a href="{{ route('login') }}" class="mt-1 hidden font-semibold text-[var(--color-primary-700)] underline" data-sync-alert-login>Masuk lagi</a>
            </div>

            @yield('content')
        </main>
    </div>

    <nav data-bottom-bar class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--color-border)] bg-[var(--color-surface)] pb-[env(safe-area-inset-bottom)]" aria-label="Navigasi utama">
        <div class="mx-auto grid h-16 max-w-3xl auto-cols-fr grid-flow-col">
            @php
                // Kasir hanya punya POS dan riwayatnya sendiri (PRD RBAC): tab yang tidak boleh dibuka tidak dirender.
                $isOwner = (bool) auth()->user()?->isOwner();
                $tabs = array_filter([
                    'kasir' => ['label' => 'Kasir', 'href' => route('pos.index'), 'icon' => 'store'],
                    'checkout' => ['label' => 'Checkout', 'href' => route('checkout.index'), 'icon' => 'bag'],
                    // Bukan halaman: membuka lembar QRIS. Owner punya 5 menu, jadi pas di tengah dan menonjol.
                    'qris' => ['label' => 'QRIS', 'href' => null, 'icon' => 'qr'],
                    'laporan' => ['label' => $isOwner ? 'Laporan' : 'Riwayat', 'href' => route('reports.transactions'), 'icon' => $isOwner ? 'chart' : 'receipt'],
                    'pengaturan' => $isOwner ? ['label' => 'Pengaturan', 'href' => route('settings.index'), 'icon' => 'gear'] : null,
                ]);
                $activeTab = trim($__env->yieldContent('activeTab', 'kasir'));
            @endphp
            @foreach ($tabs as $key => $tab)
                @if ($key === 'qris')
                    <button type="button" class="group relative flex flex-col items-center justify-center gap-1 text-xs font-medium text-[var(--color-text-muted)] focus-visible:outline-none" aria-haspopup="dialog" data-qris-open>
                        <span class="grid h-7 w-14 place-items-center">
                            <span @class([
                                'grid place-items-center rounded-full bg-[var(--color-primary-600)] text-white group-active:scale-95 group-focus-visible:outline-2 group-focus-visible:outline-offset-2 group-focus-visible:outline-[var(--color-primary-600)]',
                                'absolute -top-5 h-14 w-14 border-4 border-[var(--color-surface)] shadow-lg' => $isOwner,
                                'h-8 w-8' => ! $isOwner,
                            ])>
                                <x-nav-icon :name="$tab['icon']" :class="$isOwner ? 'h-6 w-6' : 'h-5 w-5'" />
                            </span>
                        </span>
                        <span>{{ $tab['label'] }}</span>
                    </button>
                    @continue
                @endif
                @php $active = $activeTab === $key; @endphp
                <a href="{{ $tab['href'] }}" @class([
                    'flex flex-col items-center justify-center gap-1 text-xs active:bg-[var(--color-primary-50)] focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[var(--color-primary-600)]',
                    'font-semibold text-[var(--color-primary-600)]' => $active,
                    'font-medium text-[var(--color-text-muted)]' => ! $active,
                ]) @if ($active) aria-current="page" @endif>
                    {{-- Tab aktif ditandai warna biru + teks tebal. --}}
                    <span class="grid h-7 w-14 place-items-center">
                        <span class="relative">
                            <x-nav-icon :name="$tab['icon']" class="h-6 w-6" />
                            @if ($key === 'checkout')
                                <span class="absolute -right-2.5 -top-1.5 hidden min-w-4 place-items-center rounded-[var(--radius-pill)] bg-[var(--color-danger)] px-1 text-[11px] font-bold leading-4 text-white" aria-hidden="true" data-nav-cart-count>0</span>
                            @endif
                        </span>
                    </span>
                    <span>{{ $tab['label'] }}@if ($key === 'checkout')<span class="sr-only" data-nav-cart-label></span>@endif</span>
                </a>
            @endforeach
        </div>
    </nav>

    <button type="button" class="fixed right-4 z-20 hidden h-11 w-11 place-items-center rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-primary-600)] shadow-lg active:scale-95" aria-label="Ke atas" title="Ke atas" data-scroll-top>
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
    </button>

    @include('partials.qris-sheet')
    @include('partials.confirm-modal')
</body>
</html>
