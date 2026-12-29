<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Tab Bisnis & Aplikasi di halaman Pengaturan (PRD §B).
 */
class BusinessSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
        ], [
            'name.required' => 'Nama bisnis wajib diisi.',
            'name.max' => 'Nama bisnis maksimal 160 karakter.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $business = $request->user()->business_id
            ? BusinessSetting::find($request->user()->business_id)
            : null;

        if ($business) {
            $business->update([
                'name' => $data['name'],
                'address' => $request->filled('address') ? $request->string('address')->toString() : null,
                'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
                'email' => $request->filled('email') ? $request->string('email')->toString() : null,
            ]);
        } else {
            // User lama tanpa business_id (mis. hasil seeder) → buat baris baru lalu tautkan.
            $business = BusinessSetting::create([
                'name' => $data['name'],
                'address' => $request->filled('address') ? $request->string('address')->toString() : null,
                'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
                'email' => $request->filled('email') ? $request->string('email')->toString() : null,
            ]);

            $request->user()->update(['business_id' => $business->id]);
        }

        return redirect()->route('settings.index', ['tab' => 'bisnis'])->with('status', 'Pengaturan bisnis berhasil disimpan.');
    }

    /**
     * Hapus akun permanen (PRD §B / US-12): konfirmasi password, lalu hapus user,
     * seluruh data transaksi/operasional, dan master data bila ini bisnis terakhir
     * (AccountDeletionService).
     */
    public function destroy(Request $request, AccountDeletionService $deletion): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
            'confirm_text' => ['required', 'in:HAPUS'],
        ], [
            'password.required' => 'Password wajib diisi untuk konfirmasi.',
            'confirm_text.required' => 'Ketik HAPUS untuk konfirmasi.',
            'confirm_text.in' => 'Ketik HAPUS (huruf besar) untuk konfirmasi.',
        ]);

        $user = $request->user();

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password salah.'])->withInput();
        }

        $deletion->delete($user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Akun dan data bisnis telah dihapus permanen.')
            ->with('wipe_device', true);
    }
}
