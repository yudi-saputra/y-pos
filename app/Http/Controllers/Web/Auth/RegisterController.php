<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if ($this->alreadySetUp()) {
            return redirect()->route('login')->with('status', 'Registrasi sudah ditutup. Instance ini sudah punya pemilik toko.');
        }

        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        if ($this->alreadySetUp()) {
            return redirect()->route('login')->with('status', 'Registrasi sudah ditutup. Instance ini sudah punya pemilik toko.');
        }

        $user = DB::transaction(function () use ($request) {
            $business = BusinessSetting::create([
                'name' => $request->string('name')->toString(),
            ]);

            return User::create([
                'business_id' => $business->id,
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->toString(),
                'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
                'password' => $request->string('password')->toString(),
                'role' => User::ROLE_OWNER,
                'is_active' => true,
            ]);
        });

        Auth::login($user, remember: true);

        return redirect()->route('pos.index')->with('status', 'Akun berhasil dibuat. Selamat datang di Y-POS!');
    }

    /**
     * Y-POS satu toko per instalasi (docs/02-ERD.md §business_id). Registrasi hanya
     * untuk owner pertama; setelah itu kasir dibuat lewat menu Kasir (role:owner),
     * bukan lewat form publik ini — mencegah siapa pun jadi OWNER baru di instance yang sama.
     */
    private function alreadySetUp(): bool
    {
        return BusinessSetting::query()->exists();
    }
}
