<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\ReceiptSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReceiptSettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.receipt', [
            'receipt' => ReceiptSetting::current(),
            'paperSizes' => ReceiptSetting::PAPER_SIZES,
            'business' => auth()->user()?->business_id
                ? BusinessSetting::find(auth()->user()->business_id)
                : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'header_text' => ['nullable', 'string', 'max:500'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'watermark_text' => ['nullable', 'string', 'max:120'],
            'paper_size' => ['required', 'in:'.implode(',', ReceiptSetting::PAPER_SIZES)],
            'show_tax' => ['boolean'],
            'show_payment_method' => ['boolean'],
            'show_notes' => ['boolean'],
            'sequential_numbering' => ['boolean'],
            'show_logo' => ['boolean'],
            'show_watermark' => ['boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'logo_size' => ['nullable', 'integer', 'between:20,80'],
        ], [
            'paper_size.required' => 'Ukuran kertas wajib dipilih.',
            'paper_size.in' => 'Ukuran kertas tidak dikenal.',
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'logo_size.between' => 'Ukuran logo harus antara 20% dan 80%.',
        ]);

        $receipt = ReceiptSetting::current();

        $receipt->fill([
            'header_text' => $request->filled('header_text') ? $request->string('header_text')->toString() : null,
            'footer_text' => $request->filled('footer_text') ? $request->string('footer_text')->toString() : null,
            'watermark_text' => $request->filled('watermark_text') ? $request->string('watermark_text')->toString() : null,
            'paper_size' => $data['paper_size'],
            'logo_size' => $data['logo_size'] ?? $receipt->logo_size,
            'show_tax' => $request->boolean('show_tax'),
            'show_payment_method' => $request->boolean('show_payment_method'),
            'show_notes' => $request->boolean('show_notes'),
            'sequential_numbering' => $request->boolean('sequential_numbering'),
        ]);

        if ($request->boolean('remove_logo') && ! $request->hasFile('logo') && $receipt->logo_path) {
            Storage::disk('public')->delete($receipt->logo_path);
            $receipt->logo_path = null;
        }

        if ($request->hasFile('logo')) {
            if ($receipt->logo_path && Storage::disk('public')->exists($receipt->logo_path)) {
                Storage::disk('public')->delete($receipt->logo_path);
            }

            $receipt->logo_path = $request->file('logo')->store('receipt', 'public');
        }

        $receipt->save();

        return redirect()->route('settings.receipt')->with('status', 'Pengaturan struk berhasil disimpan.');
    }

    /** Preview struk (dirender dari pengaturan tersimpan). */
    public function preview(): View
    {
        return view('settings.receipt-preview', [
            'receipt' => ReceiptSetting::current(),
            'business' => auth()->user()?->business_id
                ? BusinessSetting::find(auth()->user()->business_id)
                : null,
        ]);
    }
}
