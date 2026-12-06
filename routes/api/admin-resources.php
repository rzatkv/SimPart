<?php

use App\Http\Controllers\Api\Admin\CatalogController;
use App\Http\Controllers\Api\Admin\ContentController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\DashboardLayoutController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\SettingsController;
use App\Http\Controllers\Api\Admin\TicketController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WalletController;
use Illuminate\Support\Facades\Route;

// Admin resource routes — /api/v1/admin/* (JSON, spec envelope).
// Mounted under the v1 prefix by routes/api.php; the COORDINATOR wires
// this file into routes/api/admin.php at integration (BE-AUTH owns
// admin.php, the admins table, Admin model and the EnsureAdmin /
// RequireAdminRole middleware — this file only USES their aliases).
//
// Role matrix (enforced by the admin.role middleware):
//   all roles ............ dashboard, orders list/show, catalog read,
//                          users list/show, tickets list/show, content
//                          read, dashboard-layout (own layout only)
//   admin,manager ........ order status, catalog write, content write
//   admin ................ users toggle-active, settings write
//   admin,manager,support  ticket reply/close/reopen (NOT viewer)
//   admin,manager,viewer .. wallet (support excluded)
//   admin,manager ......... settings read
Route::prefix('v1/admin')->middleware(['admin.auth', 'admin.audit', 'admin.secure'])->group(function (): void {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Dashboard layout (own layout only)
    Route::get('/dashboard-layout', [DashboardLayoutController::class, 'show']);
    Route::put('/dashboard-layout', [DashboardLayoutController::class, 'update']);

    // Orders
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
        ->middleware('admin.role:admin,manager');

    // Catalog — SIMs
    Route::get('/sims', [CatalogController::class, 'simsIndex']);
    Route::get('/sims/{sim}', [CatalogController::class, 'simsShow']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/sims', [CatalogController::class, 'simsStore']);
        Route::patch('/sims/{sim}', [CatalogController::class, 'simsUpdate']);
        Route::delete('/sims/{sim}', [CatalogController::class, 'simsDestroy']);
    });

    // Catalog — phones
    Route::get('/phones', [CatalogController::class, 'phonesIndex']);
    Route::get('/phones/{phone}', [CatalogController::class, 'phonesShow']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/phones', [CatalogController::class, 'phonesStore']);
        Route::patch('/phones/{phone}', [CatalogController::class, 'phonesUpdate']);
        Route::delete('/phones/{phone}', [CatalogController::class, 'phonesDestroy']);
    });

    // Catalog — accessories
    Route::get('/accessories', [CatalogController::class, 'accessoriesIndex']);
    Route::get('/accessories/{accessory}', [CatalogController::class, 'accessoriesShow']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/accessories', [CatalogController::class, 'accessoriesStore']);
        Route::patch('/accessories/{accessory}', [CatalogController::class, 'accessoriesUpdate']);
        Route::delete('/accessories/{accessory}', [CatalogController::class, 'accessoriesDestroy']);
    });

    // Catalog — SIM packs
    Route::get('/packs', [CatalogController::class, 'packsIndex']);
    Route::get('/packs/{pack}', [CatalogController::class, 'packsShow']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/packs', [CatalogController::class, 'packsStore']);
        Route::patch('/packs/{pack}', [CatalogController::class, 'packsUpdate']);
        Route::delete('/packs/{pack}', [CatalogController::class, 'packsDestroy']);
    });

    // Users
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
        ->middleware('admin.role:admin');

    // Tickets
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::middleware('admin.role:admin,manager,support')->group(function (): void {
        Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply']);
        Route::patch('/tickets/{ticket}/close', [TicketController::class, 'close']);
        Route::patch('/tickets/{ticket}/reopen', [TicketController::class, 'reopen']);
    });

    // Wallet — admin,manager,viewer (support excluded)
    Route::middleware('admin.role:admin,manager,viewer')->group(function (): void {
        Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
        Route::get('/wallet/summary', [WalletController::class, 'summary']);
    });

    // Content — slides + blog
    Route::get('/slides', [ContentController::class, 'slidesIndex']);
    Route::get('/slides/{slide}', [ContentController::class, 'slidesShow']);
    Route::get('/blog', [ContentController::class, 'blogIndex']);
    Route::get('/blog/{post}', [ContentController::class, 'blogShow']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/slides', [ContentController::class, 'slidesStore']);
        Route::patch('/slides/{slide}', [ContentController::class, 'slidesUpdate']);
        Route::delete('/slides/{slide}', [ContentController::class, 'slidesDestroy']);
        Route::post('/blog', [ContentController::class, 'blogStore']);
        Route::patch('/blog/{post}', [ContentController::class, 'blogUpdate']);
        Route::delete('/blog/{post}', [ContentController::class, 'blogDestroy']);
    });

    // Settings — read admin,manager; write admin only
    Route::get('/settings', [SettingsController::class, 'index'])
        ->middleware('admin.role:admin,manager');
    Route::patch('/settings', [SettingsController::class, 'update'])
        ->middleware('admin.role:admin');
});
