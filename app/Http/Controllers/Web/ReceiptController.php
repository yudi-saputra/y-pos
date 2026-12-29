<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\ReceiptSetting;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Struk digital (PRD §D): tampil ulang dari riwayat transaksi,
 * mengikuti Pengaturan Struk (logo, header/footer, watermark, toggle).
 */
class ReceiptController extends Controller
{
    public function show(Request $request, string $invoice): View
    {
        $transaction = Transaction::query()
            ->with(['items', 'customer:id,name,phone', 'kasir:id,name'])
            ->where('invoice_no', $invoice)
            ->first();

        $user = $request->user();

        // Kasir hanya boleh membuka struk transaksinya sendiri (CLAUDE.md RBAC).
        if ($transaction && $user->isKasir() && $transaction->kasir_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk membuka struk ini.');
        }

        return view('pos.receipt', [
            'invoice' => $invoice,
            'transaction' => $transaction,
            'receipt' => ReceiptSetting::current(),
            'business' => $user->business_id ? BusinessSetting::find($user->business_id) : null,
        ]);
    }
}
