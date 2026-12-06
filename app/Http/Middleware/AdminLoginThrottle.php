<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin login throttle: 5 failed login attempts (per IP + email) lock
 * further attempts for 15 minutes. The coordinator wires this onto the
 * admin login route at integration.
 *
 * Mechanics: the limiter is checked before the controller runs; a hit is
 * recorded only when the response is a 401 (failed login), and cleared
 * on success — so legitimate logins never consume the budget.
 */
class AdminLoginThrottle
{
    public const MAX_ATTEMPTS = 5;

    public const LOCKOUT_SECONDS = 900; // 15 minutes

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'TOO_MANY_REQUESTS',
                    'message' => 'به دلیل تلاش‌های ناموفق، ورود برای '.ceil($seconds / 60).' دقیقه قفل شد. لطفاً بعداً تلاش کنید.',
                ],
            ], 429);
        }

        $response = $next($request);

        if ($response->getStatusCode() === 401) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
        } elseif ($response->getStatusCode() === 200) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    public function throttleKey(Request $request): string
    {
        $email = strtolower(trim((string) $request->input('email', '')));

        return 'admin-login:'.sha1($request->ip().'|'.$email);
    }
}
