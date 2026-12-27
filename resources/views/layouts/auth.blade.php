{{-- Layout halaman auth: mobile-first, tanpa bottom nav --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2563EB">
    <title>@yield('title', 'Y-POS')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--color-bg)] text-[var(--color-text)] antialiased">
    {{-- Progress bar tipis saat pindah halaman / submit --}}
    <div class="fixed inset-x-0 top-0 z-50 hidden h-0.5 overflow-hidden bg-[var(--color-primary-100)]" data-page-progress role="progressbar" aria-label="Memuat halaman">
        <div class="h-full w-1/3 animate-[page-progress_1s_ease-in-out_infinite] bg-[var(--color-primary-600)]"></div>
    </div>

    <div class="mx-auto flex min-h-screen w-full max-w-md flex-col px-4 py-6">
        @hasSection('back')
            <a href="@yield('back')" class="mb-4 grid h-10 w-10 place-items-center self-start rounded-full border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)]" aria-label="Kembali">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </a>
        @endif

        @yield('content')
    </div>
</body>
</html>
