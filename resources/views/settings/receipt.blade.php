@extends('layouts.app')

@section('title', 'Kelola Printer')
@section('activeTab', 'pengaturan')
@section('back', route('settings.index'))

@section('hide_header_extras', '1')

@section('content')
    <x-settings.status />

    @php
        $card = 'overflow-hidden rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)]';
        $cardTitle = 'border-b border-[var(--color-border)] px-4 py-3 text-sm font-semibold';
        $field = 'w-full rounded-[var(--radius-sm)] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm outline-none placeholder:text-[var(--color-text-faint)] focus:border-[var(--color-primary-500)] focus:ring-3 focus:ring-[var(--color-primary-100)]';
    @endphp

    {{-- Layar lebar: isian di kiri, pratinjau menetap di kanan. --}}
    <div class="md:grid md:grid-cols-[minmax(0,1fr)_302px] md:items-start md:gap-5">
        <form method="POST" action="{{ route('settings.receipt.update') }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate data-receipt-form>
            @csrf
            @method('PUT')

            <section class="{{ $card }}" aria-labelledby="receipt-look">
                <h2 id="receipt-look" class="{{ $cardTitle }}">Kertas dan logo</h2>
                <div class="flex flex-col gap-4 p-4">
                    <div>
                        <p class="mb-1.5 text-[13px] font-medium">Ukuran kertas</p>
                        <div class="grid grid-cols-2 gap-1 rounded-[var(--radius-sm)] bg-[var(--color-bg)] p-1" role="radiogroup" aria-label="Ukuran kertas">
                            @foreach ($paperSizes as $size)
                                <label class="cursor-pointer rounded-[var(--radius-sm)] py-2.5 text-center text-sm font-medium text-[var(--color-text-muted)] has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-[var(--color-primary-200)] has-[:checked]:bg-[var(--color-surface)] has-[:checked]:font-semibold has-[:checked]:text-[var(--color-primary-700)] has-[:checked]:shadow-[var(--shadow-card)]">
                                    <input type="radio" name="paper_size" value="{{ $size }}" class="sr-only" @checked(old('paper_size', $receipt->paper_size) === $size)>
                                    {{ $size }}
                                </label>
                            @endforeach
                        </div>
                        @error('paper_size')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-settings.image-input
                            name="logo"
                            label="Logo"
                            alt="Logo struk"
                            :url="$receipt->logo_path ? Storage::disk('public')->url($receipt->logo_path) : null"
                            empty-title="Unggah logo"
                            filled-title="Ganti logo"
                            hint="JPG atau PNG, maksimal 2 MB. Dicetak hitam."
                        />
                        @if ($receipt->logo_path)
                            <label class="mt-1 flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-[var(--color-danger)]">
                                <input type="checkbox" name="remove_logo" value="1" class="h-4 w-4 accent-[var(--color-danger)]">
                                Hapus logo saat disimpan
                            </label>
                        @endif
                    </div>

                    <div>
                        <label for="logo_size" class="mb-1 flex justify-between text-[13px] font-medium">
                            <span>Ukuran Logo</span>
                            <output for="logo_size" class="font-semibold text-[var(--color-primary-700)]" data-logo-size-value>{{ old('logo_size', $receipt->logo_size) }}%</output>
                        </label>
                        <input id="logo_size" name="logo_size" type="range" min="20" max="80" step="5" value="{{ old('logo_size', $receipt->logo_size) }}" class="h-11 w-full accent-[var(--color-primary-600)]">
                        <p class="text-xs text-[var(--color-text-muted)]">Persen dari lebar kertas. Standar struk: 40%.</p>
                        @error('logo_size')
                            <p class="mt-1 text-xs text-[var(--color-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="{{ $card }}" aria-labelledby="receipt-texts">
                <h2 id="receipt-texts" class="{{ $cardTitle }}">Teks struk</h2>
                <div class="flex flex-col gap-4 p-4">
                    <div>
                        <label for="header_text" class="mb-1.5 block text-[13px] font-medium">Tagline Toko</label>
                        <input id="header_text" name="header_text" type="text" maxlength="100" value="{{ old('header_text', $receipt->header_text) }}" placeholder="Contoh: Cantik Alami Setiap Hari" class="{{ $field }} h-12">
                        <p class="mt-1 text-xs text-[var(--color-text-muted)]">Tampil tepat di bawah nama toko. Kosongkan jika tidak dipakai.</p>
                    </div>
                    <div>
                        <label for="footer_text" class="mb-1.5 block text-[13px] font-medium">Ucapan penutup</label>
                        <textarea id="footer_text" name="footer_text" rows="2" maxlength="500" placeholder="Contoh: Terima kasih sudah berbelanja" class="{{ $field }} py-2.5">{{ old('footer_text', $receipt->footer_text) }}</textarea>
                    </div>
                    <div>
                        <label for="watermark_text" class="mb-1.5 block text-[13px] font-medium">Catatan kecil paling bawah</label>
                        <input id="watermark_text" name="watermark_text" type="text" value="{{ old('watermark_text', $receipt->watermark_text) }}" maxlength="120" placeholder="Contoh: Barang tidak dapat ditukar" class="{{ $field }} h-11">
                    </div>
                    <p class="text-xs leading-relaxed text-[var(--color-text-muted)]">
                        Nama, alamat, dan telepon toko tampil otomatis.
                        <a href="{{ route('settings.index', ['tab' => 'bisnis']) }}" class="font-semibold text-[var(--color-primary-600)] underline">Ubah data toko</a>
                    </p>
                </div>
            </section>

            <section class="{{ $card }}" aria-labelledby="receipt-lines">
                <h2 id="receipt-lines" class="{{ $cardTitle }}">Baris yang dicetak</h2>
                <div class="divide-y divide-[var(--color-border)] [&_label]:px-4">
                    @foreach ([
                        ['show_payment_method', 'Metode Pembayaran', 'Tunai, QRIS, atau kasbon'],
                        ['show_notes', 'Catatan Pesanan', 'Catatan yang diisi saat checkout'],
                        ['sequential_numbering', 'No. Urut', 'Nomor urut pesanan'],
                        ['show_tax', 'Tampilkan Pajak', 'Baris pajak di struk'],
                    ] as [$key, $label, $desc])
                        <x-settings.toggle :name="$key" :label="$label" :desc="$desc" :checked="old($key, $receipt->{$key})" />
                    @endforeach
                </div>
            </section>

            {{-- Printer Bluetooth di luar cakupan MVP (CLAUDE.md). --}}
            <p class="px-1 text-xs text-[var(--color-text-muted)]">Printer Bluetooth segera hadir.</p>

            {{-- Aksi selalu terjangkau, di atas navigasi bawah. --}}
            <div data-bottom-bar class="sticky bottom-[calc(env(safe-area-inset-bottom)+4rem)] z-10 -mx-4 flex gap-2.5 border-t border-[var(--color-border)] bg-[var(--color-bg)] px-4 pt-3 pb-[calc(0.75rem+var(--nav-raise,0px))] md:mx-0 md:px-0">
                <button type="button" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-surface)] text-sm font-semibold active:scale-[0.99] md:hidden" data-paper-modal-open>
                    Preview Struk
                </button>
                <button type="submit" class="inline-flex h-12 flex-1 items-center justify-center rounded-[var(--radius-md)] bg-[var(--color-primary-600)] text-sm font-semibold text-white transition hover:bg-[var(--color-primary-700)] active:scale-[0.99]" data-loading-text="Menyimpan...">
                    Simpan
                </button>
            </div>
        </form>

        <aside class="sticky top-[4.5rem] hidden max-h-[calc(100vh-9.5rem)] overflow-y-auto md:block" aria-label="Pratinjau struk">
            <p class="mb-2 text-center text-xs text-[var(--color-text-muted)]">Pratinjau, data belanja hanya contoh</p>
            @include('settings.partials.receipt-paper', ['live' => true])
        </aside>
    </div>

    {{-- Pratinjau langsung dari isian form, termasuk yang belum disimpan. --}}
    <div class="fixed inset-0 z-50 hidden" data-paper-modal>
        <div class="absolute inset-0 bg-[rgba(15,23,42,0.4)]" data-paper-modal-close></div>
        <div class="absolute inset-x-0 bottom-0 mx-auto max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--color-bg)] px-4 pb-[calc(env(safe-area-inset-bottom)+16px)]" role="dialog" aria-modal="true" aria-labelledby="paper-modal-title">
            <div class="sticky top-0 z-10 -mx-4 mb-4 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3">
                <div>
                    <h2 id="paper-modal-title" class="text-base font-semibold">Preview Struk</h2>
                    <p class="text-xs text-[var(--color-text-muted)]">Data belanja hanya contoh</p>
                </div>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-full bg-[var(--color-bg)] text-[var(--color-text-muted)]" aria-label="Tutup" data-paper-modal-close>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 6 12 12"/><path d="m18 6-12 12"/></svg>
                </button>
            </div>
            @include('settings.partials.receipt-paper', ['live' => true])
        </div>
    </div>
@endsection
