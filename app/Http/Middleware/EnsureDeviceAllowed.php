<?php

namespace App\Http\Middleware;

use App\Models\DeviceSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Perangkat yang dikeluarkan owner kehilangan sesinya pada permintaan berikutnya.
 * Data antrean di perangkat tidak disentuh dan terkirim setelah masuk lagi.
 */
class EnsureDeviceAllowed
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $deviceId = DeviceSession::currentId($request);

        if (! $user || $deviceId === null || ! DeviceSession::query()
            ->where('user_id', $user->id)->where('device_id', $deviceId)->whereNotNull('revoked_at')->exists()) {
            return $next($request);
        }

        // Hanya perangkat ini: sesi "ingat saya" di perangkat lain milik akun yang sama tetap hidup.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->is('api/*') || $request->expectsJson()) {
            abort(401, 'Perangkat ini sudah dikeluarkan.');
        }

        return redirect()->route('login')->with('status', 'Perangkat ini dikeluarkan oleh pemilik toko. Masuk lagi untuk melanjutkan.');
    }
}
