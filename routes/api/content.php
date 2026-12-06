<?php

use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

// Content endpoints (blog, pricing guide, rand detector, settings) +
// support tickets (buyer panel) — implemented by the content agent.
//
// NOTE (scope correction, Reza 2026-12-05 19:44): SimPart does NOT take
// ads. There are deliberately NO post-ad routes here (no POST /ads,
// no GET /ads/mine); the frontend's ثبت آگهی page is out of scope.

// Blog (public)
Route::get('blog', [ContentController::class, 'blogIndex']);
Route::get('blog/categories', [ContentController::class, 'blogCategories']);
Route::get('blog/{slug}', [ContentController::class, 'blogShow']);

// Pricing guide (public)
Route::get('pricing/factors', [ContentController::class, 'pricingFactors']);
Route::post('pricing/estimate', [ContentController::class, 'pricingEstimate']);

// Rand detector (public; 30 requests/minute per IP)
Route::get('detector/rand-types', [ContentController::class, 'randTypes']);
Route::post('detector/detect', [ContentController::class, 'detect'])->middleware('throttle:30,1');

// Settings (public, read-only subset)
Route::get('settings', [ContentController::class, 'settings']);

// Support tickets (Sanctum; scoped to the authenticated user's own tickets)
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('tickets', [TicketController::class, 'store']);
    Route::get('tickets', [TicketController::class, 'index']);
    Route::get('tickets/{id}', [TicketController::class, 'show']);
    Route::post('tickets/{id}/replies', [TicketController::class, 'reply']);
    Route::post('tickets/{id}/close', [TicketController::class, 'close']);
    Route::get('tickets/{id}/attachments/{message}/download', [TicketController::class, 'download']);
});
