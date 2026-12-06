<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // No-SSH install: must run FIRST in the web group (before
        // EncryptCookies) so the /install wizard can serve its first page
        // before any .env exists. See EnsureInstallKey.
        $middleware->prependToGroup('web', \App\Http\Middleware\EnsureInstallKey::class);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Admin middleware aliases (BE-AUTH contract): EnsureAdmin +
        // RequireAdminRole live in App\Http\Middleware. Registered here
        // because routes/api/admin-resources.php references them; if
        // BE-AUTH registers the same aliases, the later call wins with
        // identical values.
        // Active-session activity tracking (Telegram-style sessions):
        // api group ONLY — never the web group. Best-effort, never 401s.
        $middleware->appendToGroup('api', \App\Http\Middleware\UpdateSessionActivity::class);

        $middleware->alias([
            'admin.auth' => \App\Http\Middleware\EnsureAdmin::class,
            'admin.role' => \App\Http\Middleware\RequireAdminRole::class,
            'admin.throttle' => \App\Http\Middleware\AdminLoginThrottle::class,
            'admin.audit' => \App\Http\Middleware\AdminAuditLog::class,
            'admin.secure' => \App\Http\Middleware\SecureHeaders::class,
            'session.activity' => \App\Http\Middleware\UpdateSessionActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Spec-shaped error envelopes for API requests (agents' controllers
        // return these inline, but middleware-raised auth/throttle failures
        // go through here — e.g. the track endpoint's throttle:10,1).
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['ok' => false, 'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'برای دسترسی به این بخش وارد شوید.']], 401);
            }
        });
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['ok' => false, 'error' => ['code' => 'TOO_MANY_REQUESTS', 'message' => 'درخواست‌های شما بیش از حد مجاز است. لطفاً کمی صبر کنید.']], 429);
            }
        });
    })->create();
