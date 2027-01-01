<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Hub Pengaturan (3 tab: Kelola / Bisnis / Aplikasi — PRD §C).
 * Tab Kelola berisi pintu masuk ke master data. Bisnis & Aplikasi menyusul di Langkah 16.
 */
class SettingsController extends Controller
{
    public const TABS = [
        'kelola' => 'Kelola',
        'bisnis' => 'Bisnis',
        'aplikasi' => 'Aplikasi',
    ];

    public function index(Request $request): View
    {
        $tab = (string) $request->string('tab');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'kelola';

        $menuGroups = [
            'Produk dan harga' => [
                ['label' => 'Kelola Produk', 'desc' => 'Nama, harga, stok, dan varian', 'route' => 'products.index', 'icon' => '<path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"/><path d="M4 7l8 4 8-4"/><path d="M12 11v10"/>'],
                ['label' => 'Kelola Kategori', 'desc' => 'Kelompok produk di layar kasir', 'route' => 'categories.index', 'icon' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
                ['label' => 'Kelola Diskon', 'desc' => 'Potongan persen atau nominal', 'route' => 'discounts.index', 'icon' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>'],
            ],
            'Pelanggan dan tim' => [
                ['label' => 'Kelola Kasir', 'desc' => 'Tambah dan atur akun kasir', 'route' => 'cashiers.index', 'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 8.5a3 3 0 0 1 0 5"/><path d="M19 21a6 6 0 0 0-3-5.2"/>'],
                ['label' => 'Kelola Pelanggan', 'desc' => 'Data pelanggan dan tipenya', 'route' => 'customers.index', 'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
                ['label' => 'Kelola Piutang', 'desc' => 'Catat pembayaran kasbon', 'route' => 'receivables.index', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
            ],
            'Struk dan pembayaran' => [
                ['label' => 'Kelola Printer', 'desc' => 'Ukuran kertas, logo, dan isi struk', 'route' => 'settings.receipt', 'icon' => '<path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="1"/><path d="M7 16h10v4H7z"/>'],
                ['label' => 'Kelola QRIS', 'desc' => 'Gambar QR untuk pembayaran', 'route' => 'settings.qris', 'icon' => '<rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2z"/><path d="M18 18h2v2h-2z"/>'],
            ],
            'Tampilan' => [
                ['label' => 'Warna Aplikasi', 'desc' => 'Biru atau maroon', 'route' => 'settings.appearance', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18"/><path d="M12 8h7.5M12 12h9M12 16h7.5"/>'],
            ],
        ];

        $user = $request->user();
        $business = $user->business_id ? BusinessSetting::find($user->business_id) : null;

        return view('settings.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'menuGroups' => $menuGroups,
            'business' => $business,
        ]);
    }
}
