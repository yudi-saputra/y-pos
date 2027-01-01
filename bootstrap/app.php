<?php

use App\Http\Controllers\Web\OnboardingController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureDeviceAllowed;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureActive::class,
            'device' => EnsureDeviceAllowed::class,
            'role' => EnsureRole::class,
        ]);

        // PWA memanggil /api/v1/sync dari browser dengan sesi login (cookie), bukan bearer token.
        $middleware->statefulApi();

        // Tamu yang belum lihat onboarding diarahkan ke sana dulu, baru ke halaman Masuk.
        $middleware->redirectGuestsTo(fn ($request) => $request->hasCookie(OnboardingController::COOKIE)
            ? route('login')
            : route('onboarding.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
