<?php

use App\Http\Controllers\Api\Admin\AdminAuthController;
use Illuminate\Support\Facades\Route;

// Admin auth endpoints — /api/v1/admin/* (routes/api.php already wraps in v1).
//
// NOTE: the protected routes use the `admin.auth` middleware alias
// (EnsureAdmin, guard `admin`) — registered in bootstrap/app.php by
// BE-RES with the same values BE-AUTH would use. It returns the spec
// 401 envelope (UNAUTHENTICATED) when the Sanctum token is
// missing/invalid or belongs to a regular user. Resource endpoints
// (orders, catalog, users, tickets, wallet, content, settings) are
// owned by BE-RES and live in routes/api/admin-resources.php —
// do NOT require that file here.
Route::prefix('admin')->group(function (): void {
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('admin.throttle');

    Route::middleware(['admin.auth', 'admin.audit', 'admin.secure'])->group(function (): void {
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::post('/change-password', [AdminAuthController::class, 'changePassword']);
    });
});
