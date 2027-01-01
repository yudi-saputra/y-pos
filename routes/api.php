<?php

use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

// API v1 — auth: Bearer token (Sanctum). Lihat docs/05-API-SPEC.md.
Route::prefix('v1')->middleware(['auth:sanctum', 'active', 'device'])->group(function () {
    Route::post('/sync/push', [SyncController::class, 'push'])->name('api.sync.push');
    Route::get('/sync/pull', [SyncController::class, 'pull'])->name('api.sync.pull');
});
