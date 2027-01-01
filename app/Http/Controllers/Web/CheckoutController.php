<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\QrisSetting;
use App\Models\ReceiptSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
        'kasbon' => 'Kasbon',
        'lainnya' => 'Lainnya',
    ];

    public function index(Request $request): View
    {
        return view('pos.checkout', [
            // Diskon non-aktif tidak muncul saat checkout (PRD US-05).
            'discounts' => Discount::query()->active()->orderBy('name')->get(),
            'paymentMethods' => self::PAYMENT_METHODS,
            'customers' => Customer::query()->active()->orderBy('name')->get(['uuid', 'name', 'phone']),
            // QRIS ditampilkan saat metode QRIS dipilih (hanya bila aktif + ada gambarnya).
            'qris' => QrisSetting::current(),
            // Untuk "Cetak Pesanan": struk isi keranjang mengikuti Pengaturan Struk.
            'receipt' => ReceiptSetting::current(),
            'business' => $request->user()->business_id ? BusinessSetting::find($request->user()->business_id) : null,
        ]);
    }
}
