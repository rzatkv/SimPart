<?php

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

// Web installer — no-SSH cPanel install (Step 5). Registered BEFORE the
// SPA catch-all in routes/web.php so /install is never swallowed.
// Every step aborts 404 once storage/install.lock exists (except
// /install/done, which is shown right after the lock is written).
Route::prefix('install')->name('install.')->group(function (): void {
    Route::get('/', [InstallController::class, 'index']);
    Route::get('/requirements', [InstallController::class, 'requirements'])->name('requirements');
    Route::get('/database', [InstallController::class, 'databaseForm'])->name('database');
    Route::post('/database', [InstallController::class, 'databaseSave']);
    Route::get('/setup', [InstallController::class, 'setupForm'])->name('setup');
    Route::post('/setup', [InstallController::class, 'setupSave']);
    Route::get('/migrate', [InstallController::class, 'migrate'])->name('migrate');
    Route::get('/admin', [InstallController::class, 'adminForm'])->name('admin');
    Route::post('/admin', [InstallController::class, 'adminSave']);
    Route::get('/done', [InstallController::class, 'done'])->name('done');
});
