<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Onboarding 5 slide — layar pra-login (sebelum Masuk/Daftar).
 * Status "sudah lihat" disimpan di cookie `ypos_onboarded` (bukan di user),
 * jadi onboarding tampil sekali per perangkat dan tidak mengulang setelah login.
 */
class OnboardingController extends Controller
{
    public const COOKIE = 'ypos_onboarded';

    public const COOKIE_MINUTES = 60 * 24 * 365;

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user() || $request->hasCookie(self::COOKIE)) {
            return redirect()->route($request->user() ? 'pos.index' : 'login');
        }

        return view('onboarding.index', ['slides' => $this->slides()]);
    }

    public function complete(Request $request): RedirectResponse
    {
        return redirect()
            ->route($request->user() ? 'pos.index' : 'login')
            ->withCookie(cookie(self::COOKIE, '1', self::COOKIE_MINUTES));
    }

    /**
     * 5 slide onboarding (PRD US-01). Warna ikon pakai token lembut dari style guide §2.3.
     *
     * @return array<int, array<string, string|bool>>
     */
    private function slides(): array
    {
        return [
            [
                'eyebrow' => 'Kasir',
                'title' => 'Catat Penjualan',
                'description' => 'Pilih produk, masukkan ke keranjang, lalu terima pembayaran.',
                'icon' => '<path d="M3 9l1.5-5h15L21 9"/><path d="M4 9h16v11a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9Z"/><path d="M9 21v-6h6v6"/>',
                'bg' => 'bg-[var(--color-primary-50)]',
                'fg' => 'text-[var(--color-primary-600)]',
            ],
            [
                'eyebrow' => 'Kelola Stok & Kategori',
                'title' => 'Atur Produk dan Stok',
                'description' => 'Tambah produk, kelompokkan per kategori, dan cek sisa stoknya.',
                'icon' => '<path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"/><path d="M4 7l8 4 8-4"/><path d="M12 11v10"/>',
                'bg' => 'bg-[var(--color-success-bg)]',
                'fg' => 'text-[var(--color-success)]',
            ],
            [
                'eyebrow' => 'Laporan',
                'title' => 'Lihat Hasil Penjualan',
                'description' => 'Cek penjualan per hari, minggu, atau bulan, termasuk produk yang paling laku.',
                'icon' => '<path d="M4 19V5"/><path d="M4 19h16"/><rect x="8" y="11" width="3" height="5"/><rect x="13" y="8" width="3" height="8"/>',
                'bg' => 'bg-[var(--color-primary-50)]',
                'fg' => 'text-[var(--color-primary-600)]',
            ],
            [
                'eyebrow' => 'Printer',
                'title' => 'Cetak Struk',
                'description' => 'Cetak lewat printer thermal dan Bluetooth belum tersedia. Saat ini struk dibuat dalam bentuk digital.',
                'icon' => '<path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="1"/><path d="M7 16h10v4H7z"/>',
                'bg' => 'bg-[var(--color-primary-50)]',
                'fg' => 'text-[var(--color-primary-600)]',
                'teaser' => true,
            ],
            [
                'eyebrow' => 'Sinkronisasi',
                'title' => 'Tetap Jalan Saat Offline',
                'description' => 'Transaksi tetap bisa dicatat tanpa internet. Begitu online, data dikirim ke server sehingga tidak hilang saat Anda ganti HP.',
                'icon' => '<path d="M6 16a4 4 0 0 1 .5-8 5.5 5.5 0 0 1 10.6 1.4A3.5 3.5 0 0 1 17 16H6Z"/>',
                'bg' => 'bg-[var(--color-warning-bg)]',
                'fg' => 'text-[var(--color-warning)]',
            ],
        ];
    }
}
