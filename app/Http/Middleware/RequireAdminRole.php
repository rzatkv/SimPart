<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-route admin role gate. Allowed roles come from the route, either
 * as middleware parameters (`admin.role:admin,manager`) or via the
 * constructor (`new RequireAdminRole('admin,manager')`). Roles are the
 * shared contract strings: admin / manager / support / viewer.
 *
 * Permission intent (enforced by the role lists BE-RES declares per
 * route): admin = all; manager = orders edit, catalog edit, content
 * edit, tickets reply, wallet view, users view; support = orders view,
 * tickets reply, users view; viewer = read-only.
 *
 * Unauthenticated (or non-admin token) -> 401 UNAUTHENTICATED.
 * Authenticated admin with a role outside the list -> 403 FORBIDDEN.
 * Registered as the `admin.role` middleware alias.
 */
class RequireAdminRole
{
    /** @var list<string> */
    protected array $allowedRoles;

    /**
     * @param  array<int, string>|string  $roles  e.g. ['admin', 'manager'] or 'admin,manager'
     */
    public function __construct(array|string $roles = [])
    {
        $this->allowedRoles = $this->normalize($roles);
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = $roles !== [] ? $this->normalize($roles) : $this->allowedRoles;

        $admin = $this->resolveAdmin($request);

        if (! $admin instanceof Admin) {
            return response()->json([
                'ok' => false,
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'برای دسترسی به این بخش وارد شوید.'],
            ], 401);
        }

        // Same hardening as EnsureAdmin: a deactivated admin's live
        // tokens are rejected (403) instead of only blocking login.
        if (! $admin->isActive()) {
            return response()->json([
                'ok' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'حساب کاربری شما غیرفعال است.'],
            ], 403);
        }

        if ($allowed !== [] && ! in_array($admin->role, $allowed, true)) {
            return response()->json([
                'ok' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'دسترسی به این بخش برای نقش شما مجاز نیست.'],
            ], 403);
        }

        return $next($request);
    }

    /**
     * Same multi-guard resolution as EnsureAdmin (see that class):
     * 'admin' guard first, then 'sanctum', then the default guard.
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

    /**
     * @param  array<int, string>|string  $roles
     * @return list<string>
     */
    protected function normalize(array|string $roles): array
    {
        $list = is_array($roles) ? $roles : [$roles];

        $flat = [];
        foreach ($list as $item) {
            foreach (explode(',', (string) $item) as $role) {
                $role = trim($role);
                if ($role !== '') {
                    $flat[] = $role;
                }
            }
        }

        return array_values(array_unique($flat));
    }
}
