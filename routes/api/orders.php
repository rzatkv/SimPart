<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

// Cart/checkout + orders (API_SPEC.md §3) and the buyer-panel account
// endpoints (addresses, favorites, demo wallet). Mounted under /api/v1
// (routes/api.php wraps this file in the v1 prefix).
//
// NOTE: these routes live here because routes/api.php only requires the
// four feature files and is owned by the parent coordinator — a later
// split into routes/api/account.php only needs a one-line require there.
//
// Support tickets live in routes/api/content.php (content agent).

// Cart / checkout (public)
Route::post('/cart/validate-promo', [OrderController::class, 'validatePromo']);
Route::post('/cart/shipping-quote', [OrderController::class, 'shippingQuote']);
Route::get('/checkout/meta', [OrderController::class, 'meta']);

// Orders
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{code}', [OrderController::class, 'show'])->middleware('throttle:10,1');

// Buyer-panel account endpoints (auth required; the controllers return the
// spec 401 envelope inline instead of the auth:sanctum middleware default)
Route::get('/addresses', [AddressController::class, 'index']);
Route::post('/addresses', [AddressController::class, 'store']);
Route::put('/addresses/{id}', [AddressController::class, 'update']);
Route::patch('/addresses/{id}', [AddressController::class, 'update']);
Route::delete('/addresses/{id}', [AddressController::class, 'destroy']);
Route::post('/addresses/{id}/set-default', [AddressController::class, 'setDefault']);

Route::get('/favorites', [FavoriteController::class, 'index']);
Route::post('/favorites', [FavoriteController::class, 'store']);
Route::delete('/favorites/{id}', [FavoriteController::class, 'destroy']);

Route::get('/wallet', [WalletController::class, 'show']);
Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
Route::post('/wallet/topup', [WalletController::class, 'topUp']);
