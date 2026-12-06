<?php

use App\Http\Controllers\Api\Admin\AdminSecurityController;
use App\Http\Controllers\Api\Admin\CampaignController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DiscountRuleController;
use App\Http\Controllers\Api\Admin\LandingPageController;
use App\Http\Controllers\Api\Admin\UserGroupController;
use Illuminate\Support\Facades\Route;

// Admin expansion routes — /api/v1/admin/* (JSON, spec envelope).
// Same mounting pattern as routes/api/admin-resources.php: the
// COORDINATOR wires this file into routes/api.php at integration
// (BE-AUTH owns admin.php, the admins table, Admin model and the
// EnsureAdmin / RequireAdminRole middleware — this file only USES
// their aliases). Do NOT require this file from admin.php.
//
// Role matrix (enforced by the admin.role middleware):
//   all roles ............ all reads, TOTP setup/verify/disable (own
//                          account), group member assignment reads
//   admin,manager ........ categories write, campaigns write,
//                          discount-rules write, landing-pages write,
//                          user-groups write, audit-logs read
//   admin ................ (none in this file — group deletion is
//                          allowed for admin+manager; the default
//                          group can never be deleted)
Route::prefix('v1/admin')->middleware(['admin.auth', 'admin.audit', 'admin.secure'])->group(function (): void {
    // Categories — shop chips (default) or accessory groups (?kind=accessory)
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::patch('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
        Route::post('/categories/{category}/assign', [CategoryController::class, 'assign']);
    });

    // Campaigns
    Route::get('/campaigns/active', [CampaignController::class, 'active']);
    Route::get('/campaigns', [CampaignController::class, 'index']);
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/campaigns', [CampaignController::class, 'store']);
        Route::patch('/campaigns/{campaign}', [CampaignController::class, 'update']);
        Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy']);
        Route::post('/campaigns/{campaign}/publish', [CampaignController::class, 'publish']);
        Route::post('/campaigns/{campaign}/unpublish', [CampaignController::class, 'unpublish']);
    });

    // Discount rules
    Route::get('/discount-rules', [DiscountRuleController::class, 'index']);
    Route::get('/discount-rules/{rule}', [DiscountRuleController::class, 'show']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/discount-rules', [DiscountRuleController::class, 'store']);
        Route::patch('/discount-rules/{rule}', [DiscountRuleController::class, 'update']);
        Route::delete('/discount-rules/{rule}', [DiscountRuleController::class, 'destroy']);
    });

    // Landing pages
    Route::get('/pages', [LandingPageController::class, 'index']);
    Route::get('/pages/{page}', [LandingPageController::class, 'show']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/pages', [LandingPageController::class, 'store']);
        Route::patch('/pages/{page}', [LandingPageController::class, 'update']);
        Route::delete('/pages/{page}', [LandingPageController::class, 'destroy']);
        Route::post('/pages/{page}/publish', [LandingPageController::class, 'publish']);
        Route::post('/pages/{page}/unpublish', [LandingPageController::class, 'unpublish']);
    });

    // User groups
    Route::get('/user-groups', [UserGroupController::class, 'index']);
    Route::get('/user-groups/{group}', [UserGroupController::class, 'show']);
    Route::get('/user-groups/{group}/members', [UserGroupController::class, 'members']);
    Route::middleware('admin.role:admin,manager')->group(function (): void {
        Route::post('/user-groups', [UserGroupController::class, 'store']);
        Route::patch('/user-groups/{group}', [UserGroupController::class, 'update']);
        Route::delete('/user-groups/{group}', [UserGroupController::class, 'destroy']);
        Route::post('/user-groups/{group}/assign', [UserGroupController::class, 'assign']);
        Route::post('/users/{user}/assign-group', [UserGroupController::class, 'assignUser']);
    });

    // Security — TOTP for the authenticated admin's own account (all roles)
    Route::post('/security/totp/setup', [AdminSecurityController::class, 'totpSetup']);
    Route::post('/security/totp/verify', [AdminSecurityController::class, 'totpVerify']);
    Route::post('/security/totp/disable', [AdminSecurityController::class, 'totpDisable']);

    // Security — audit logs (admin,manager only)
    Route::get('/security/audit-logs', [AdminSecurityController::class, 'auditLogs'])
        ->middleware('admin.role:admin,manager');
});
