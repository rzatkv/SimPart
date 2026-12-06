<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

// Auth endpoints — /api/v1/auth/* (routes/api.php already wraps in v1).
//
// NOTE: the protected routes do NOT use the `auth:sanctum` middleware:
// Laravel renders a failed `auth:sanctum` check as {"message":
// "Unauthenticated."}, and the exception handler in bootstrap/app.php is
// off-limits to this agent. Instead each protected action calls
// AuthController::requireUser(), which returns the spec error envelope
// (401 UNAUTHENTICATED) when the Sanctum token is missing/invalid.
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/captcha', [AuthController::class, 'captcha']);

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'updateMe']);
    Route::post('/password', [AuthController::class, 'changePassword']);

    // Active sessions (Telegram-style) — Sanctum user token.
    Route::get('/sessions', [SessionController::class, 'index']);
    Route::delete('/sessions/{id}', [SessionController::class, 'destroy']);
    Route::post('/sessions/terminate-others', [SessionController::class, 'terminateOthers']);
});
