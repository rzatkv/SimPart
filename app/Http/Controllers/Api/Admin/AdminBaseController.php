<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Shared helpers for the admin API (same {ok, data} / {ok:false, error}
 * envelope as the user API — API_SPEC.md).
 *
 * Auth is enforced by BE-AUTH's EnsureAdmin middleware (alias
 * 'admin.auth'); this base only resolves the already-authenticated admin
 * for controllers that need it (dashboard layout).
 */
abstract class AdminBaseController extends Controller
{
    /** Order statuses — the exact Persian strings from the brief. */
    public const ORDER_STATUSES = ['ثبت شده', 'در حال آماده‌سازی', 'ارسال شده', 'تحویل شده', 'لغو شده'];

    protected function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    protected function fail(string $code, string $message, int $status, ?array $fields = null): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($fields !== null) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    protected function validationFail($validator): JsonResponse
    {
        $fields = $validator->errors()->toArray();
        $message = (string) collect($fields)->flatten()->first();

        return $this->fail('VALIDATION_ERROR', $message, 400, $fields);
    }

    protected function notFound(string $message = 'موردی یافت نشد.'): JsonResponse
    {
        return $this->fail('NOT_FOUND', $message, 404);
    }

    /** per_page clamped to 1..50, default 15 (spec). */
    protected function perPage(Request $request): int
    {
        return max(1, min(50, (int) $request->query('per_page', 15)));
    }

    /** Standard list shape (API_SPEC.md): data + links + meta. */
    protected function paginatorArray(LengthAwarePaginator $paginator, array $items): array
    {
        return [
            'data' => $items,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * The authenticated admin, resolved behind BE-AUTH's EnsureAdmin
     * middleware. Tries the 'admin' guard first, then 'sanctum', then the
     * default guard, so the controller works whichever guard BE-AUTH wires
     * the admin token to.
     */
    protected function currentAdmin(Request $request): ?Admin
    {
        // Only ask for a guard that is actually configured: user('admin')
        // throws when the guard is not defined in config/auth.php, and
        // BE-AUTH may or may not add one.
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

    protected function requireAdmin(Request $request): Admin
    {
        $admin = $this->currentAdmin($request);

        if (! $admin) {
            throw new HttpResponseException(
                $this->fail('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401)
            );
        }

        return $admin;
    }

    /** Jalali date (fa-IR), e.g. ۱۴۰۵/۰۹/۱۴ — same as user OrderController. */
    protected function jalaliDate($date): string
    {
        $formatter = new \IntlDateFormatter(
            'fa_IR@calendar=persian',
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            'Asia/Tehran',
            0,
            'yyyy/MM/dd'
        );

        $formatted = $formatter->format($date);

        return $formatted === false ? $date->format('Y/m/d') : $formatted;
    }
}
