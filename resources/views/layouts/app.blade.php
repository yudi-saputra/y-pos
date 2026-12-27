{{-- App shell: header + slot + bottom nav 4 tab --}}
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
    <div class="mx-auto flex min-h-screen w-full max-w-3xl flex-col">
        <header class="sticky top-0 z-20 border-b border-[var(--color-border)] bg-[var(--color-surface)]">
            <div class="flex h-14 items-center justify-between gap-3 px-4">
                <div class="flex min-w-0 items-center gap-2">
                    @hasSection('back')
                        <a href="@yield('back')" class="grid h-10 w-10 place-items-center rounded-full border border-[var(--color-border)] text-[var(--color-text)]" aria-label="Kembali">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    @endif
                    <h1 class="truncate text-base font-semibold">@yield('title', 'Y-POS')</h1>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Status sync placeholder (Fase 3 offline-first) --}}
                    <span class="inline-flex items-center gap-1.5 rounded-[var(--radius-pill)] bg-[var(--color-primary-50)] px-2.5 py-1 text-xs font-medium text-[var(--color-primary-700)]" data-sync-status>
                        <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-success)]"></span>
                        Online
                    </span>
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-[var(--color-primary-600)] text-xs font-semibold text-white" aria-label="Akun">YP</span>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-4 pb-24">@yield('content')</main>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--color-border)] bg-[var(--color-surface)] pb-[env(safe-area-inset-bottom)]" aria-label="Navigasi utama">
        <div class="mx-auto grid max-w-3xl grid-cols-4">
            @php
                $tabs = [
                    'kasir' => ['label' => 'Kasir', 'href' => '#', 'icon' => 'store'],
                    'checkout' => ['label' => 'Checkout', 'href' => '#', 'icon' => 'bag'],
                    'laporan' => ['label' => 'Laporan', 'href' => '#', 'icon' => 'chart'],
                    'pengaturan' => ['label' => 'Pengaturan', 'href' => '#', 'icon' => 'gear'],
                ];
            @endphp
            @foreach ($tabs as $key => $tab)
                @php $active = ($activeTab ?? 'kasir') === $key; @endphp
                <a href="{{ $tab['href'] }}" @class([
                    'flex flex-col items-center gap-1 py-2.5 text-[11px] font-medium',
                    'text-[var(--color-primary-600)]' => $active,
                    'text-[var(--color-text-muted)]' => ! $active,
                ]) aria-current="{{ $active ? 'page' : 'false' }}">
                    <x-nav-icon :name="$tab['icon']" class="h-5 w-5" />
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
