<?php

use App\Http\Controllers\Api\Catalog\AccessoryController;
use App\Http\Controllers\Api\Catalog\CatalogController;
use App\Http\Controllers\Api\Catalog\DomainController;
use App\Http\Controllers\Api\Catalog\LandlineController;
use App\Http\Controllers\Api\Catalog\OperatorController;
use App\Http\Controllers\Api\Catalog\PhoneController;
use App\Http\Controllers\Api\Catalog\SimController;
use App\Http\Controllers\Api\Catalog\SimPackController;
use Illuminate\Support\Facades\Route;

// Catalog endpoints (operators, prefixes, SIMs, phones, accessories, landlines,
// domains, SIM packs, categories, home bundle) — all public.
// NOTE: no sellers endpoints — per Reza 2026-12-05 19:43 SimPart takes no ads/
// listings; the panel is buyer-only. Frontend keeps its static demo data.
// Mounted under /api/v1/catalog (see API_SPEC.md §2).
Route::prefix('catalog')->group(function (): void {
    Route::get('operators', [OperatorController::class, 'index']);
    Route::get('operators/{key}', [OperatorController::class, 'show']);
    Route::get('operators/{key}/prefixes', [OperatorController::class, 'prefixes']);

    Route::get('sims', [SimController::class, 'index']);
    Route::get('sims/{id}', [SimController::class, 'show']);

    Route::get('phones', [PhoneController::class, 'index']);
    Route::get('phones/{id}', [PhoneController::class, 'show']);

    Route::get('accessory-categories', [AccessoryController::class, 'categories']);
    Route::get('accessories', [AccessoryController::class, 'index']);
    Route::get('accessories/{id}', [AccessoryController::class, 'show']);

    Route::get('landlines', [LandlineController::class, 'index']);
    Route::get('domains', [DomainController::class, 'index']);

    Route::get('sim-packs', [SimPackController::class, 'index']);
    Route::get('sim-packs/{id}', [SimPackController::class, 'show']);

    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('home', [CatalogController::class, 'home']);
});
