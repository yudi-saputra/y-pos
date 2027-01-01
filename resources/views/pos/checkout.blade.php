@extends('layouts.app')

@section('title', 'Checkout')
@section('activeTab', 'checkout')
@section('back', route('pos.index'))
{{-- Header Checkout ringkas: hanya tombol Tahan (tanpa badge sync & profil). --}}
@section('hide_header_extras', '1')

@section('header_actions')
    <button type="button" class="relative inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-50)] px-3 text-sm font-semibold text-[var(--color-primary-700)]" aria-label="Tahan keranjang (hold draft)" title="Tahan keranjang" data-hold-open>
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h12v16l-6-4-6 4V4Z"/></svg>
        Tahan

        {{-- Badge jumlah draft tersimpan (diisi JS dari IndexedDB) --}}
        <span class="absolute -right-1.5 -top-1.5 hidden min-w-5 place-items-center rounded-[var(--radius-pill)] bg-[var(--color-danger)] px-1 text-[11px] font-bold leading-5 text-white" data-hold-count>0</span>
    </button>

@endsection

@section('content')
    {{-- Keranjang disimpan di IndexedDB; halaman ini cangkang + state kosong. --}}
    <div data-checkout-screen data-business-name="{{ $business?->name }}" data-business-address="{{ $business?->address }}" data-business-phone="{{ $business?->phone }}" data-header-text="{{ $receipt->header_text }}" data-footer-text="{{ $receipt->footer_text }}" data-logo-url="{{ $receipt->logo_path ? Storage::disk('public')->url($receipt->logo_path) : '' }}" data-logo-size="{{ $receipt->logo_size }}" data-paper-size="{{ $receipt->paper_size }}">
        {{-- Empty state --}}
        {{-- Tinggi = layar dikurangi header, padding main, dan bottom nav, supaya kartu pas di tengah. --}}
        <div class="flex min-h-[calc(100dvh-10.5625rem-env(safe-area-inset-top)-env(safe-area-inset-bottom))] flex-col justify-center" data-cart-empty>
            <x-empty-state icon="bag" title="Keranjang Kosong" text="Tambahkan produk dari layar Kasir untuk mulai transaksi.">
                <a href="{{ route('pos.index') }}" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-[var(--radius-md)] px-5 text-sm font-semibold bg-[var(--color-primary-600)] text-white">Ke Menu Kasir</a>
            </x-empty-state>
        </div>

        <div class="hidden flex-col gap-3" data-cart-content>
            <ul class="flex flex-col gap-2.5" data-cart-items></ul>

            <div class="flex items-center justify-between gap-3">
                {{-- Disembunyikan/ditampilkan JS mengikuti isi keranjang (renderCheckout). --}}
                <button type="button" class="hidden h-11 items-center gap-1.5 rounded-[var(--radius-md)] px-2 text-sm font-semibold text-[var(--color-danger)]" data-checkout-clear>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>
                    Hapus Semua
                </button>

                <a href="{{ route('pos.index') }}" class="ml-auto inline-flex h-11 items-center gap-1.5 rounded-[var(--radius-md)] border border-[var(--color-primary-600)] bg-[var(--color-surface)] px-4 text-sm font-semibold text-[var(--color-primary-700)]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah Produk
                </a>
            </div>

            {{-- Ruang supaya kartu terakhir tidak tertutup bottom action bar --}}
            <div class="h-52" aria-hidden="true"></div>
        </div>

        {{-- Bottom action bar: ringkasan (Subtotal/Total) + menu + Proses Pembayaran --}}
        <div data-bottom-bar class="fixed inset-x-0 bottom-[calc(env(safe-area-inset-bottom)+4rem+1px)] z-30 hidden border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 pt-3 pb-[calc(0.75rem+var(--nav-raise,0px))]" data-checkout-bar>
            <div class="mx-auto flex max-w-[46rem] flex-col gap-2.5">
                {{-- Ringkasan --}}
                <div class="flex flex-col gap-1.5" data-checkout-summary>
                    <div class="hidden items-center justify-between text-sm" data-checkout-subtotal-row>
                        <span class="text-[var(--color-text-muted)]">Subtotal:</span>
                        <span class="font-semibold" data-cart-subtotal>Rp0</span>
                    </div>
                    <div class="hidden items-center justify-between text-sm" data-checkout-item-discount-row>
                        <span class="text-[var(--color-text-muted)]">Diskon item:</span>
                        <span class="font-semibold text-[var(--color-danger)]" data-checkout-item-discount-amount>-Rp0</span>
                    </div>
                    <div class="hidden items-center justify-between text-sm" data-checkout-discount-row>
                        <span class="text-[var(--color-text-muted)]">Diskon</span>
                        <span class="font-semibold text-[var(--color-danger)]" data-checkout-discount-amount>-Rp0</span>
                    </div>
                    <div class="flex items-center justify-between font-bold">
                        <span class="text-base">Total:</span>
                        <span class="text-xl tabular-nums text-[var(--color-primary-600)]" data-cart-total>Rp0</span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 border-t border-[var(--color-border)] pt-2.5">
                    <button type="button" class="grid h-12 w-12 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-bg)] text-[var(--color-text)] ring-1 ring-[var(--color-border)]" aria-label="Menu lain" data-checkout-menu-open>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                    </button>

                    <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-checkout-pay-open>
                        Proses Pembayaran
                    </button>
                </div>
            </div>
        </div>

        {{-- Bottom sheet: Proses Pembayaran --}}
        <div class="fixed inset-0 z-50 hidden" data-payment-sheet>
            <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-payment-sheet-close></div>

            <div class="absolute inset-x-0 bottom-0 mx-auto flex max-h-[94dvh] w-full max-w-3xl flex-col rounded-t-[var(--radius-lg)] bg-[var(--color-surface)]" role="dialog" aria-modal="true" aria-labelledby="payment-sheet-title">
                {{-- Kepala tetap: total tagihan selalu terlihat --}}
                <div class="flex items-start justify-between gap-3 border-b border-[var(--color-border)] px-4 py-3">
                    <div class="min-w-0">
                        <h2 id="payment-sheet-title" class="text-[13px] font-medium text-[var(--color-text-muted)]">Proses Pembayaran</h2>
                        <p class="text-2xl font-bold tabular-nums" data-checkout-sheet-total>Rp0</p>
                    </div>
                    <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-payment-sheet-close>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                    </button>
                </div>

                <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-4">
                    {{-- Pelanggan (opsional; wajib untuk kasbon) --}}
                    <div>
                        <label for="checkout-customer" class="mb-1.5 block text-[13px] font-medium">Pelanggan <span class="text-[var(--color-text-muted)] font-normal" data-checkout-customer-hint>(Opsional)</span></label>
                        <div class="flex gap-2">
                            <select id="checkout-customer" class="h-12 min-w-0 flex-1 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-3 pr-10 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-checkout-customer>
                            <option value="">Umum</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->uuid }}" data-phone="{{ $customer->phone }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                            @endforeach
                        </select>
                            <button type="button" class="grid h-12 w-12 shrink-0 place-items-center rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-[var(--color-primary-700)] ring-1 ring-[var(--color-primary-200)]" aria-label="Tambah pelanggan baru" title="Tambah pelanggan" aria-expanded="false" aria-controls="quick-customer" data-quick-customer-toggle>
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                            </button>
                        </div>
                        <p class="mt-1.5 hidden text-xs font-medium text-[#166534]" role="status" data-quick-customer-notice></p>

                        <div id="quick-customer" class="mt-2 hidden flex-col gap-2.5 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-3" data-quick-customer>
                            <p class="text-[13px] font-semibold">Pelanggan Baru</p>
                            <input type="text" maxlength="140" autocomplete="off" aria-label="Nama pelanggan" placeholder="Nama pelanggan" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-quick-customer-name>
                            <input type="tel" inputmode="tel" maxlength="32" autocomplete="off" aria-label="No. HP / WhatsApp" placeholder="No. HP / WhatsApp" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-quick-customer-phone>
                            <p class="hidden text-xs font-medium text-[var(--color-danger)]" role="alert" data-quick-customer-error></p>
                            <div class="flex gap-2">
                                <button type="button" class="h-11 flex-1 rounded-[var(--radius-md)] bg-[var(--color-surface)] text-sm font-semibold ring-1 ring-[var(--color-border)]" data-quick-customer-cancel>Batal</button>
                                <button type="button" class="h-11 flex-1 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white disabled:opacity-60" data-quick-customer-save>Simpan Pelanggan</button>
                            </div>
                        </div>
                    </div>

                    {{-- Diskon dari master (hanya diskon aktif) --}}
                    <div>
                        <label for="checkout-discount" class="mb-1.5 block text-[13px] font-medium">Diskon</label>
                        <select id="checkout-discount" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] pl-3 pr-10 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-checkout-discount>
                            <option value="">Tanpa diskon</option>
                            @foreach ($discounts as $discount)
                                <option value="{{ $discount->uuid }}" data-type="{{ $discount->type }}" data-value="{{ (float) $discount->value }}" data-name="{{ $discount->name }}">
                                    {{ $discount->name }} ({{ $discount->valueLabel() }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="border-t border-[var(--color-border)]" role="separator"></div>

                    {{-- Metode bayar --}}
                    <div>
                        <p class="mb-1.5 text-[13px] font-medium">Metode Bayar</p>
                        <div class="grid grid-cols-6 gap-2" role="radiogroup" aria-label="Metode bayar">
                            @foreach ($paymentMethods as $value => $label)
                                <label class="col-span-2 cursor-pointer [&:nth-child(n+4)]:col-span-3 rounded-[var(--radius-md)] border border-[var(--color-border)] px-3 py-2.5 text-center text-sm font-medium has-[:checked]:border-[var(--color-primary-600)] has-[:checked]:bg-[var(--color-primary-600)] has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--color-primary-500)] has-[:focus-visible]:ring-offset-2">
                                    <input type="radio" name="payment_method" value="{{ $value }}" class="sr-only" @checked($value === 'tunai') data-checkout-method>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kasbon: kapan harus dibayar. Bawaan 7 hari supaya kasir tidak perlu banyak tap. --}}
                    <div class="hidden" data-checkout-due-box>
                        <label for="checkout-due" class="mb-1.5 block text-[13px] font-medium">Jatuh Tempo <span class="text-[var(--color-danger)]">*</span></label>
                        <div class="mb-2 grid grid-cols-3 gap-2">
                            @foreach ([7, 14, 30] as $days)
                                <button type="button" class="min-h-11 rounded-[var(--radius-md)] bg-[var(--color-bg)] text-[13px] font-semibold ring-1 ring-[var(--color-border)] aria-pressed:bg-[var(--color-primary-50)] aria-pressed:text-[var(--color-primary-700)] aria-pressed:ring-[var(--color-primary-600)]" aria-pressed="false" data-checkout-due-days="{{ $days }}">{{ $days }} hari</button>
                            @endforeach
                        </div>
                        <input id="checkout-due" type="date" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-checkout-due>
                    </div>

                    {{-- Metode "Lainnya" wajib diberi keterangan supaya bisa dicocokkan saat tutup buku. --}}
                    <div class="hidden" data-checkout-note-box>
                        <label for="checkout-note" class="mb-1.5 block text-[13px] font-medium"><span data-checkout-note-label>Keterangan Pembayaran</span> <span class="text-[var(--color-danger)]" data-checkout-note-required>*</span></label>
                        <input id="checkout-note" type="text" maxlength="100" autocomplete="off" placeholder="Contoh: DANA, voucher, barter" class="h-12 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-checkout-note>
                    </div>

                    {{-- QRIS: gambar merchant muncul saat metode QRIS dipilih --}}
                    @if ($qris->is_active && $qris->image_path)
                        <div class="hidden flex-col items-center gap-2.5 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] p-3.5 text-center" data-checkout-qris>
                            <p class="text-[13px] font-medium">Scan QRIS untuk membayar</p>

                            <img src="{{ Storage::disk('public')->url($qris->image_path) }}" alt="QRIS {{ $qris->merchant_name ?: 'Merchant' }}" class="h-48 w-48 rounded-[var(--radius-md)] bg-white object-contain">

                            @if ($qris->merchant_name)
                                <p class="text-xs font-semibold">{{ $qris->merchant_name }}</p>
                            @endif

                            <p class="text-xs text-[var(--color-text-muted)]">Total tagihan: <span class="font-semibold text-[var(--color-text)]" data-checkout-qris-total>Rp0</span></p>
                        </div>
                    @endif

                    {{-- Uang bayar + kembalian (khusus tunai) --}}
                    <div class="flex flex-col gap-2" data-checkout-cash>
                        <div>
                            <label for="checkout-paid" class="mb-1.5 block text-[13px] font-medium">Uang Bayar</label>
                            <input id="checkout-paid" type="text" inputmode="numeric" autocomplete="off" value="" placeholder="0" class="h-14 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-xl font-bold tabular-nums outline-none focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-checkout-paid>
                            {{-- Diisi JS mengikuti total: Uang Pas + 20 rb, 50 rb, 100 rb. --}}
                            <div class="mt-2 grid grid-cols-4 gap-2" data-checkout-quick></div>
                        </div>
                        <div class="flex items-center justify-between rounded-[var(--radius-md)] bg-[var(--color-bg)] px-3.5 py-3">
                            <span class="text-[13px] font-medium" data-checkout-change-label>Kembalian</span>
                            <span class="text-base font-bold" data-checkout-change>Rp0</span>
                        </div>
                    </div>
                </div>

                {{-- Kaki tetap: pesan + tombol simpan tidak perlu digulir --}}
                <div class="flex flex-col gap-2 border-t border-[var(--color-border)] px-4 pt-3 pb-[calc(env(safe-area-inset-bottom)+12px)]">
                    <p class="hidden rounded-[var(--radius-md)] bg-[var(--color-danger-bg)] px-3.5 py-2.5 text-sm text-[var(--color-danger)]" role="alert" data-checkout-error></p>

                    <p class="hidden rounded-[var(--radius-md)] bg-[var(--color-success-bg)] px-3.5 py-2.5 text-sm text-[var(--color-success)]" role="status" data-checkout-success></p>

                    <button type="button" class="inline-flex h-12 w-full items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99] disabled:opacity-60" data-checkout-save>
                        Simpan Transaksi
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom sheet: menu lain (Tahan / Cetak Pesanan / Download Pesanan) --}}
    <div class="fixed inset-0 z-50 hidden" data-checkout-menu>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-checkout-menu-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="checkout-menu-title">
            <div class="mb-3 flex items-center justify-between">
                <h2 id="checkout-menu-title" class="text-base font-semibold">Menu</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-checkout-menu-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <button type="button" class="flex w-full items-center gap-3 border-b border-[var(--color-border)] py-3 text-left" data-checkout-menu-item="hold">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h12v16l-6-4-6 4V4Z"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Tahan</span>
                    <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Simpan keranjang sebagai draft/open bill</span>
                </span>
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>

            <button type="button" class="flex w-full items-center gap-3 border-b border-[var(--color-border)] py-3 text-left" data-checkout-menu-item="print">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="1"/><path d="M7 16h10v4H7z"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Cetak Pesanan</span>
                    <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Cetak struk pesanan sebelum dibayar</span>
                </span>
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>

            <button type="button" class="flex w-full items-center gap-3 py-3 text-left" data-checkout-menu-item="download">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="m8 11 4 4 4-4"/><path d="M5 20h14"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Download Pesanan</span>
                    <span class="mt-0.5 block text-xs text-[var(--color-text-muted)]">Simpan gambar struk sebelum dibayar</span>
                </span>
                <svg class="h-5 w-5 shrink-0 text-[var(--color-text-faint)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>
        </div>
    </div>

    {{-- Template baris item keranjang (di-clone oleh JS) --}}
    <template data-cart-item-template>
        <li data-cart-row class="rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
            <div class="flex items-start gap-3">
                <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-[var(--radius-md)] bg-[var(--color-primary-50)] text-xl font-bold leading-none tracking-wide text-[var(--color-primary-600)]" data-item-image></span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold" data-item-name></p>
                    <p class="mt-1 truncate text-xs text-[var(--color-text-muted)]" data-item-meta></p>
                    <p class="mt-0.5 text-xs text-[var(--color-text-muted)]"><span data-item-unitprice></span></p>
                </div>

                <div class="relative shrink-0">
                    <button type="button" class="grid h-10 w-10 place-items-center rounded-[var(--radius-md)] bg-[var(--color-bg)] text-[var(--color-text)] aria-expanded:bg-[var(--color-primary-50)] aria-expanded:text-[var(--color-primary-700)]" aria-label="Diskon dan catatan item" aria-expanded="false" data-item-menu-open>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                    </button>

                    <div class="absolute right-0 top-12 z-20 hidden w-52 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] p-1 shadow-lg" data-item-menu>
                        <button type="button" class="flex h-11 w-full items-center gap-2.5 rounded-[var(--radius-sm)] px-3 text-left text-sm font-medium text-[var(--color-text)] hover:bg-[var(--color-border)] focus-visible:bg-[var(--color-border)]" data-item-discount-open>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                            <span class="truncate" data-item-discount-label>Tambahkan Diskon</span>
                        </button>
                        <button type="button" class="flex h-11 w-full items-center gap-2.5 rounded-[var(--radius-sm)] px-3 text-left text-sm font-medium text-[var(--color-text)] hover:bg-[var(--color-border)] focus-visible:bg-[var(--color-border)]" data-item-note-open>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h14v16l-4-3H5V4Z"/></svg>
                            <span data-item-note-label>Tambah Catatan</span>
                        </button>
                        <div class="my-1 border-t border-[var(--color-border)]" role="separator"></div>
                        <button type="button" class="flex h-11 w-full items-center gap-2.5 rounded-[var(--radius-sm)] px-3 text-left text-sm font-medium text-[var(--color-danger)] hover:bg-[var(--color-danger-bg)] focus-visible:bg-[var(--color-danger-bg)] disabled:pointer-events-none disabled:opacity-40" data-item-reset>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                            <span>Reset Semua</span>
                        </button>
                    </div>
                </div>
            </div>

            <p class="mt-2.5 line-clamp-2 hidden rounded-[var(--radius-sm)] bg-[var(--color-primary-50)] px-2.5 py-1.5 text-xs text-[var(--color-primary-700)]" data-item-note></p>

            <div class="mt-2.5 hidden items-center justify-between gap-3 text-xs" data-item-discount-row>
                <span class="shrink-0 text-[var(--color-text-muted)]">Diskon item:</span>
                <span class="min-w-0 truncate font-semibold text-[var(--color-danger)]" data-item-discount-amount>-Rp0</span>
            </div>

            <div class="mt-3 flex items-center justify-between gap-3">
                <div class="flex shrink-0 items-center gap-1 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-1">
                    <button type="button" class="relative grid h-8 w-8 place-items-center rounded-[var(--radius-sm)] bg-[var(--color-surface)] text-[var(--color-text)] shadow-[var(--shadow-card)] before:absolute before:-inset-1.5 before:content-['']" aria-label="Kurangi jumlah" data-item-dec>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                    </button>

                    <input type="number" inputmode="numeric" min="1" step="1" value="1" aria-label="Jumlah item" class="h-8 w-10 rounded-[var(--radius-sm)] bg-transparent text-center text-sm font-bold outline-none focus:ring-2 focus:ring-[var(--color-primary-500)]" data-item-qty-input>

                    <button type="button" class="relative grid h-8 w-8 place-items-center rounded-[var(--radius-sm)] bg-[var(--color-surface)] text-[var(--color-text)] shadow-[var(--shadow-card)] before:absolute before:-inset-1.5 before:content-['']" aria-label="Tambah jumlah" data-item-inc>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                    </button>
                </div>
                <div class="min-w-0 text-right">
                    <p class="hidden text-xs text-[var(--color-text-faint)] line-through" data-item-gross></p>
                    <p class="text-lg font-bold tabular-nums" data-item-price></p>
                </div>
            </div>
        </li>
    </template>

    {{-- Bottom sheet: diskon per item --}}
    <div class="fixed inset-0 z-50 hidden" data-item-discount-sheet>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-item-discount-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="item-discount-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="item-discount-title" class="text-base font-semibold">Diskon Item</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-item-discount-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <p class="mb-3 truncate text-sm text-[var(--color-text-muted)]" data-item-discount-product></p>

            <div class="flex flex-col gap-2">
                <button type="button" class="group flex h-12 w-full items-center gap-3 rounded-[var(--radius-md)] border border-[var(--color-border)] px-3.5 text-sm font-medium aria-pressed:border-[var(--color-primary-600)] aria-pressed:bg-[var(--color-primary-50)]" aria-pressed="false" data-item-discount-option data-discount-uuid="" data-discount-type="" data-discount-value="0" data-discount-name="">
                    <span class="flex-1 text-left">Tanpa diskon</span>
                    <svg class="invisible h-4 w-4 shrink-0 text-[var(--color-primary-600)] group-aria-pressed:visible" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                </button>

                @foreach ($discounts as $discount)
                    <button type="button" class="group flex h-12 w-full items-center gap-3 rounded-[var(--radius-md)] border border-[var(--color-border)] px-3.5 text-sm font-medium aria-pressed:border-[var(--color-primary-600)] aria-pressed:bg-[var(--color-primary-50)]" aria-pressed="false" data-item-discount-option data-discount-uuid="{{ $discount->uuid }}" data-discount-type="{{ $discount->type }}" data-discount-value="{{ (float) $discount->value }}" data-discount-name="{{ $discount->name }}">
                        <span class="min-w-0 flex-1 truncate text-left">{{ $discount->name }}</span>
                        <span class="text-[var(--color-text-muted)]">{{ $discount->valueLabel() }}</span>
                        <svg class="invisible h-4 w-4 shrink-0 text-[var(--color-primary-600)] group-aria-pressed:visible" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Bottom sheet: catatan per item --}}
    <div class="fixed inset-0 z-50 hidden" data-item-note-sheet>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-item-note-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="item-note-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="item-note-title" class="text-base font-semibold">Catatan Item</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-item-note-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            <p class="mb-3 truncate text-sm text-[var(--color-text-muted)]" data-item-note-product></p>

            <form class="flex flex-col gap-4" novalidate data-item-note-form>
                <div>
                    <label for="item-note-input" class="mb-1.5 block text-[13px] font-medium">Catatan (Opsional)</label>
                    <textarea id="item-note-input" rows="3" maxlength="120" placeholder="Contoh: tanpa kemasan, tulis nama pengirim" class="w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 py-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-item-note-input></textarea>
                    <p class="mt-1.5 text-xs text-[var(--color-text-muted)]">Tercetak di struk di bawah nama produk. Maks. 120 karakter.</p>
                </div>

                <button type="button" class="-mt-1 hidden h-11 items-center gap-1.5 self-start text-sm font-semibold text-[var(--color-danger)]" data-item-note-remove>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>
                    Hapus Catatan
                </button>

                <div class="flex gap-2.5">
                    <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-bg)] text-sm font-semibold text-[var(--color-text)] ring-1 ring-[var(--color-border)]" data-item-note-cancel>Batal</button>
                    <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white" data-item-note-save>Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Bottom sheet: Tahan keranjang (hold draft) --}}
    <div class="fixed inset-0 z-50 hidden" data-hold-sheet>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-hold-close></div>

        <div class="absolute inset-x-0 bottom-0 mx-auto w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-surface)] p-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="hold-sheet-title">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="hold-sheet-title" class="text-base font-semibold">Tahan Keranjang</h2>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-hold-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>

            {{-- Simpan keranjang sekarang --}}
            <div class="mb-4 flex flex-col gap-2.5 rounded-[var(--radius-md)] bg-[var(--color-bg)] p-3" data-hold-current>
                <p class="text-sm font-medium">Simpan keranjang saat ini sebagai draft</p>
                <input type="text" maxlength="100" placeholder="Nama draft (opsional)" aria-label="Nama draft" class="h-11 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3.5 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]" data-hold-label>
                <button type="button" class="inline-flex h-11 w-full items-center justify-center gap-1.5 rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white" data-hold-save>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 4h12v16l-6-4-6 4V4Z"/></svg>
                    Tahan Keranjang
                </button>
            </div>

            <p class="mb-2 text-[13px] font-medium">Draft Tersimpan</p>

            <ul class="flex flex-col gap-2" data-hold-list></ul>

            <x-empty-state icon="receipt" title="Belum ada draft tersimpan." compact hidden data-hold-empty />
        </div>
    </div>

    {{-- Modal konfirmasi disediakan global oleh layout (partials/confirm-modal). --}}
@endsection
