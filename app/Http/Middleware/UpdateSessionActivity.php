<?php

namespace App\Http\Middleware;

use App\Services\SessionRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Update a session's last_active_at, at most once per 60 seconds.
 *
 * Best-effort only: it NEVER returns 401 and NEVER touches a
 * public/unauthenticated request — it only updates when a valid
 * Sanctum token with a matching session record exists. Any failure
 * is swallowed so activity tracking can never break the API.
 */
class UpdateSessionActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('api/v1/*')) {
            SessionRecorder::touchActivity($request);
        }

        return $response;
    }
}
