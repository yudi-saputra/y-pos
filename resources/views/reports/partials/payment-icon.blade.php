{{-- Ikon metode pembayaran (outline 24px). --}}
<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($method)
        @case('tunai')
            <rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>
            @break
        @case('qris')
            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM21 14v.01M21 18v3h-3M14 21h.01"/>
            @break
        @case('transfer')
            <path d="M7 7h13l-3-3M17 17H4l3 3"/>
            @break
        @case('kasbon')
            <path d="M5 4a1 1 0 0 1 1-1h13v18H6a1 1 0 0 1-1-1z"/><path d="M9 8h6M9 12h4"/>
            @break
        @default
            <path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>
    @endswitch
</svg>
