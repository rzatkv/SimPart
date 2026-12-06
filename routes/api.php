<?php

use Illuminate\Support\Facades\Route;

// SimPart API v1 — user-side routes inside the v1 group; admin resource
// files declare their own `v1/admin` prefix, so they are required at the
// TOP LEVEL below (requiring them inside the group would double-prefix).
Route::prefix('v1')->group(function (): void {
    require __DIR__.'/api/auth.php';
    require __DIR__.'/api/admin.php';
    require __DIR__.'/api/catalog.php';
    require __DIR__.'/api/orders.php';
    require __DIR__.'/api/content.php';
});

// Admin resource + expansion routes (own `v1/admin` prefix + admin.auth).
require __DIR__.'/api/admin-resources.php';
require __DIR__.'/api/admin-expansion.php';
require __DIR__.'/api/admin-sessions.php';
