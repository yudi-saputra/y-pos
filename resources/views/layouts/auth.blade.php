{{-- Layout halaman auth: mobile-first, tanpa bottom nav --}}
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
    <title>{{ $__env->hasSection('title') ? trim($__env->yieldContent('title')).' | Y-POS' : 'Y-POS (Point of Sales)' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--color-bg)] text-[var(--color-text)] antialiased" @if (session('wipe_device')) data-wipe-device="1" @endif>
    {{-- Progress bar tipis saat pindah halaman / submit --}}
    <div class="fixed inset-x-0 top-0 z-50 hidden h-0.5 overflow-hidden bg-[var(--color-primary-100)]" data-page-progress role="progressbar" aria-label="Memuat halaman">
        <div class="h-full w-1/3 animate-[page-progress_1s_ease-in-out_infinite] bg-[var(--color-primary-600)]"></div>
    </div>
    @include('partials.page-loader')

    <div class="mx-auto flex min-h-screen w-full max-w-md flex-col px-4 py-6">
        @hasSection('back')
            <a href="@yield('back')" data-back-link class="mb-4 grid h-10 w-10 place-items-center self-start rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]" aria-label="Kembali">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </a>
        @endif

        @yield('content')
    </div>
</body>
</html>
