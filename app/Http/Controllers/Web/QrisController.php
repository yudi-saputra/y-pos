<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\QrisSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class QrisController extends Controller
{
    public function edit(): View
    {
        return view('settings.qris', ['qris' => QrisSetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'merchant_name' => ['nullable', 'string', 'max:160'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['boolean'],
        ], [
            'merchant_name.max' => 'Nama merchant maksimal 160 karakter.',
            'image.image' => 'File QRIS harus berupa gambar.',
            'image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        $qris = QrisSetting::current();

        $qris->merchant_name = $request->filled('merchant_name') ? $request->string('merchant_name')->toString() : null;
        $qris->is_active = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            if ($qris->image_path && Storage::disk('public')->exists($qris->image_path)) {
                Storage::disk('public')->delete($qris->image_path);
            }

            $qris->image_path = $request->file('image')->store('qris', 'public');
        }

        $qris->save();

        return redirect()->route('settings.qris')->with('status', 'Pengaturan QRIS berhasil disimpan.');
    }
}
