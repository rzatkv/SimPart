<?php

use App\Http\Controllers\Api\Admin\AdminSessionController;
use Illuminate\Support\Facades\Route;

// Admin session routes — /api/v1/admin/sessions/* (JSON, spec envelope).
// Own `v1/admin` prefix + admin.auth, like routes/api/admin-resources.php.
// Role `admin` ONLY (manager/support/viewer get 403 FORBIDDEN via
// admin.role:admin). `admin.audit` logs every request here (method +
// path + admin_id + status), so every termination is audit-logged.
//
// `user_id` (list filter) and terminate-user/{userId} accept either a
// numeric user id OR a mobile number — the admin frontend sends the
// mobile (demo users carry no numeric id).
Route::prefix('v1/admin')->middleware(['admin.auth', 'admin.audit', 'admin.secure', 'admin.role:admin'])->group(function (): void {
    Route::get('/sessions', [AdminSessionController::class, 'index']);
    Route::delete('/sessions/{id}', [AdminSessionController::class, 'destroy']);
    Route::post('/sessions/terminate-user/{userId}', [AdminSessionController::class, 'terminateUser']);
});
