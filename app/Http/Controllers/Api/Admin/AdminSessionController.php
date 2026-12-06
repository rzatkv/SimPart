<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActiveSession;
use App\Models\Admin;
use App\Models\User;
use App\Services\SessionRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin session management — role `admin` ONLY (the routes enforce
 * `admin.role:admin`; manager/support/viewer get 403 FORBIDDEN there).
 *
 * Lists/terminates USER (buyer) sessions. Admins' own sessions are
 * recorded too (see AdminAuthController) but are not listed here —
 * this endpoint is the user-session overview.
 *
 * `user_id` accepts either a numeric user id OR a mobile number
 * (the admin frontend sends the mobile — demo users carry no numeric
 * id). The same applies to terminate-user/{userId}.
 *
 * AUDIT: these routes run under the `admin.audit` middleware
 * (AdminAuditLog), which logs method + path + admin_id + status of
 * every admin API request — every termination here is audit-logged
 * by that middleware; no extra rows are written.
 */
class AdminSessionController extends Controller
{
    /**
     * GET /api/v1/admin/sessions?user_id=&q=&page=&per_page=
     * Live user sessions only, newest activity first. `q` searches
     * user name / family / mobile.
     */
    public function index(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $query = ActiveSession::live()->where('sessionable_type', User::class);

        $userIdParam = $request->query('user_id');
        if (is_string($userIdParam) && trim($userIdParam) !== '') {
            $resolved = $this->resolveUserId(trim($userIdParam));
            // Unresolvable id/mobile matches nothing (empty list).
            $query->where('sessionable_id', $resolved ?? -1);
        }

        $q = $request->query('q');
        if (is_string($q) && trim($q) !== '') {
            $needle = '%'.trim($q).'%';
            $userIds = User::where('name', 'like', $needle)
                ->orWhere('family', 'like', $needle)
                ->orWhere('mobile', 'like', $needle)
                ->pluck('id');
            $query->whereIn('sessionable_id', $userIds);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = $query->with('sessionable')
            ->orderByDesc('last_active_at')
            ->paginate($perPage);

        $sessions = $paginator->getCollection()->map(function (ActiveSession $session) {
            /** @var User|null $user */
            $user = $session->sessionable instanceof User ? $session->sessionable : null;

            return [
                'id' => $session->id,
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => trim(($user->name ?? '').' '.($user->family ?? '')),
                    'mobile' => $user->mobile,
                ] : ['id' => $session->sessionable_id, 'name' => null, 'mobile' => null],
                'device' => $session->device,
                'platform' => $session->platform,
                'ip_address' => $session->ip_address,
                'location' => $session->location,
                'logged_in_at' => $session->logged_in_at?->toIso8601String(),
                'last_active_at' => $session->last_active_at?->toIso8601String(),
            ];
        })->all();

        return response()->json([
            'ok' => true,
            'data' => [
                'sessions' => $sessions,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
        ]);
    }

    /**
     * DELETE /api/v1/admin/sessions/{id} — terminate any user's session.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $session = ActiveSession::live()
            ->where('sessionable_type', User::class)
            ->find($id);

        if (! $session) {
            return $this->error('SESSION_NOT_FOUND', 'نشست یافت نشد.', 404);
        }

        SessionRecorder::terminate($session);

        return response()->json([
            'ok' => true,
            'data' => ['message' => 'نشست پایان یافت.'],
        ]);
    }

    /**
     * POST /api/v1/admin/sessions/terminate-user/{userId} — terminate
     * all live sessions of one user. {userId} is a numeric id OR a
     * mobile number.
     */
    public function terminateUser(Request $request, string $userId): JsonResponse
    {
        $admin = $this->requireAdmin($request);
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $resolved = $this->resolveUserId(trim($userId));
        $user = $resolved !== null ? User::find($resolved) : null;

        if (! $user) {
            return $this->error('NOT_FOUND', 'کاربر یافت نشد.', 404);
        }

        $count = SessionRecorder::terminateAllExcept($user);

        return response()->json([
            'ok' => true,
            'data' => ['terminated_count' => $count],
        ]);
    }

    /**
     * Resolve a `user_id` value to a numeric user id. A value matching
     * the mobile pattern (^09 + 9 digits, after Persian/Arabic digit
     * normalization) is looked up as a mobile; anything else numeric
     * is treated as the id itself. Returns null when it cannot be
     * resolved to an existing user.
     */
    protected function resolveUserId(string $value): ?int
    {
        $value = SessionRecorder::normalizeDigits(trim($value));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^09\d{9}$/', $value)) {
            return User::where('mobile', $value)->value('id');
        }

        if (ctype_digit($value)) {
            $id = (int) $value;

            return User::where('id', $id)->exists() ? $id : null;
        }

        return null;
    }

    /**
     * Defensive check (routes already enforce admin.auth +
     * admin.role:admin): resolves the admin the same way
     * AdminAuthController::requireAdmin does.
     */
    protected function requireAdmin(Request $request): Admin|JsonResponse
    {
        $admin = null;

        foreach (['admin', 'sanctum'] as $guard) {
            if (! in_array($guard, array_keys(config('auth.guards', [])), true)) {
                continue;
            }

            $candidate = $request->user($guard);

            if ($candidate instanceof Admin) {
                $admin = $candidate;
                break;
            }
        }

        if (! $admin instanceof Admin) {
            $fallback = $request->user();
            if ($fallback instanceof Admin) {
                $admin = $fallback;
            }
        }

        if (! $admin instanceof Admin) {
            return $this->error('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401);
        }

        if (! $admin->isActive()) {
            return $this->error('FORBIDDEN', 'حساب کاربری شما غیرفعال است.', 403);
        }

        $request->setUserResolver(fn () => $admin);

        return $admin;
    }

    protected function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
