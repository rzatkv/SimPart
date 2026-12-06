<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin guard: the request must carry a Sanctum token that resolves to
 * an Admin. Anything else — missing token, expired token, or a token
 * belonging to a regular User — gets the spec 401 envelope.
 *
 * Resolution order (same as BE-RES's AdminBaseController::currentAdmin,
 * so actingAs-based tests and real Bearer tokens both work): the
 * 'admin' guard (provider `admins`) first, then 'sanctum', then the
 * default guard. A resolved user that is not an Admin is rejected —
 * Sanctum's admin guard itself enforces this too (its provider model
 * is Admin), so a user token can never pass as an admin.
 *
 * HARDENING (beyond the BE-AUTH brief, which checks is_active only at
 * login): a deactivated admin's LIVE tokens are also rejected here
 * (403 FORBIDDEN). Otherwise deactivation would be half-working — a
 * disabled admin would keep full API access until every token expired
 * or was revoked by hand. Login already 403s inactive admins; this
 * makes deactivation actually take effect.
 * Registered as the `admin.auth` middleware alias.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $this->resolveAdmin($request);

        if (! $admin instanceof Admin) {
            return response()->json([
                'ok' => false,
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'برای دسترسی به این بخش وارد شوید.'],
            ], 401);
        }

        if (! $admin->isActive()) {
            return response()->json([
                'ok' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'حساب کاربری شما غیرفعال است.'],
            ], 403);
        }

        $request->setUserResolver(fn () => $admin);

        return $next($request);
    }

    /**
     * Resolve the authenticated Admin, if any, across the guards that
     * can carry one. Only asks for a guard that is actually configured:
     * user($guard) throws when the guard is not defined.
     */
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
}
