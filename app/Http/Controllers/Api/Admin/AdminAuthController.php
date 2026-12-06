<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\AdminChangePasswordRequest;
use App\Http\Requests\Api\Admin\AdminLoginRequest;
use App\Models\Admin;
use App\Services\SessionRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    /**
     * POST /api/v1/admin/login — public.
     * Unknown email or wrong password -> 401 UNAUTHENTICATED.
     * Inactive admin (is_active = false) -> 403 FORBIDDEN.
     */
    public function login(AdminLoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $admin = Admin::where('email', $data['email'])->first();

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            return $this->error('UNAUTHENTICATED', 'ایمیل یا رمز عبور اشتباه است.', 401);
        }

        if (! $admin->isActive()) {
            return $this->error('FORBIDDEN', 'حساب کاربری شما غیرفعال است.', 403);
        }

        $newToken = $admin->createToken('admin');
        $token = $newToken->plainTextToken;

        try {
            SessionRecorder::record(
                $admin,
                $newToken->plainTextToken,
                $newToken->accessToken->getKey(),
                $request
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'admin' => $this->adminArray($admin),
                'token' => $token,
            ],
        ]);
    }

    /**
     * GET /api/v1/admin/me — admin token required (EnsureAdmin).
     */
    public function me(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        return response()->json([
            'ok' => true,
            'data' => ['admin' => $this->adminArray($admin)],
        ]);
    }

    /**
     * POST /api/v1/admin/logout — admin token required. Revokes the
     * current token only.
     */
    public function logout(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $token = $admin->currentAccessToken();

        if ($token) {
            // Mark the session revoked as well as deleting the token.
            // Guarded: actingAs mock tokens (tests) have no real id/row.
            try {
                SessionRecorder::terminateByTokenId((int) $token->getKey());
            } catch (\Throwable) {
                // No real token row to revoke.
            }

            try {
                $token->delete();
            } catch (\Throwable) {
                // No real token row to delete.
            }
        }

        return response()->json([
            'ok' => true,
            'data' => ['message' => 'با موفقیت خارج شدید.'],
        ]);
    }

    /**
     * POST /api/v1/admin/change-password — admin token required.
     * Request: current_password + password (+ password_confirmation).
     * Wrong current password -> 400 VALIDATION_ERROR.
     */
    public function changePassword(AdminChangePasswordRequest $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $data = $request->validated();

        if (! Hash::check($data['current_password'], $admin->password)) {
            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'رمز عبور فعلی اشتباه است.',
                    'fields' => ['current_password' => ['رمز عبور فعلی اشتباه است.']],
                ],
            ], 400);
        }

        $admin->password = $data['password'];
        $admin->save();

        return response()->json([
            'ok' => true,
            'data' => ['message' => 'رمز عبور تغییر کرد.'],
        ]);
    }

    /**
     * Resolve the Sanctum admin for a protected action. Returns the admin,
     * or the spec 401 envelope (the routes also run EnsureAdmin; this is
     * the same defensive check the user AuthController uses, with the
     * same multi-guard resolution as EnsureAdmin so actingAs-based
     * tests and real Bearer tokens both work).
     */
    protected function requireAdmin(Request $request): Admin|JsonResponse
    {
        $admin = $this->resolveAdmin($request);

        if (! $admin instanceof Admin) {
            return $this->error('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401);
        }

        // Same hardening as EnsureAdmin: a deactivated admin's live
        // tokens are rejected (403) instead of only blocking login.
        if (! $admin->isActive()) {
            return $this->error('FORBIDDEN', 'حساب کاربری شما غیرفعال است.', 403);
        }

        $request->setUserResolver(fn () => $admin);

        return $admin;
    }

    /** Same multi-guard resolution as EnsureAdmin (see that class). */
    protected function resolveAdmin(Request $request): ?Admin
    {
        $guards = array_keys(config('auth.guards', []));

        foreach (['admin', 'sanctum'] as $guard) {
            if (! in_array($guard, $guards, true)) {
                continue;
            }

            $user = $request->user($guard);
            if ($user instanceof Admin) {
                return $user;
            }
        }

        $user = $request->user();
        if ($user instanceof Admin) {
            return $user;
        }

        return null;
    }

    /** Public admin shape (never includes the password hash). */
    protected function adminArray(Admin $admin): array
    {
        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
        ];
    }

    protected function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
