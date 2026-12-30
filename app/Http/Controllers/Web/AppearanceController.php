<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Warna aplikasi, berlaku untuk satu toko (semua akun). */
class AppearanceController extends Controller
{
    public function edit(): View
    {
        return view('settings.appearance', [
            'themes' => BusinessSetting::THEMES,
            'current' => BusinessSetting::themeKey(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['theme' => ['required', Rule::in(array_keys(BusinessSetting::THEMES))]],
            ['theme.required' => 'Pilih satu warna.', 'theme.in' => 'Warna tidak dikenal.'],
        );

        // Belum ada data bisnis (mis. hasil seeder) → buat barisnya dulu.
        if (BusinessSetting::query()->doesntExist()) {
            BusinessSetting::create(['name' => 'Y-POS']);
        }

        BusinessSetting::query()->update($data);

        return redirect()->route('settings.appearance')->with('status', 'Warna aplikasi berhasil disimpan.');
    }
}
