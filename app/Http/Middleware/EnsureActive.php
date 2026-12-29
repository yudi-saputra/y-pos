<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang dinonaktifkan kehilangan akses seketika, termasuk sesi yang masih hidup.
 */
class EnsureActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->is_active) {
            return $next($request);
        }

        // API: 403 tanpa logout; outbox di perangkat tetap utuh.
        if ($request->is('api/*') || $request->expectsJson()) {
            abort(403, 'Akun Anda dinonaktifkan.');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Akun Anda dinonaktifkan. Hubungi pemilik toko.');
    }
}
