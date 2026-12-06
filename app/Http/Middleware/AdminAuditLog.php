<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\AdminAuditLog as AdminAuditLogModel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Admin audit log: records method + path + admin_id + HTTP status of
 * every admin API request into admin_audit_logs. Best-effort — a
 * logging failure must never break the response. Reading the audit log
 * itself is not logged (it would log its own reads forever).
 * The coordinator wires this onto the admin group at integration.
 */
class AdminAuditLog
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->shouldSkip($request)) {
                return $response;
            }

            $admin = $request->user();

            AdminAuditLogModel::create([
                'admin_id' => $admin instanceof Admin ? $admin->id : null,
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'status' => $response->getStatusCode(),
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]);
        } catch (Throwable) {
            // Audit logging must never break the admin API.
        }

        return $response;
    }

    private function shouldSkip(Request $request): bool
    {
        return $request->is('api/v1/admin/security/audit-logs');
    }
}
