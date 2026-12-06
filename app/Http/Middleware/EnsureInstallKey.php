<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;

/**
 * No-SSH install support (Step 5): the web installer must serve its
 * first page BEFORE any .env exists, but Laravel's EncryptCookies
 * middleware throws MissingAppKeyException when APP_KEY is empty.
 *
 * This middleware runs FIRST in the web group (prepended in
 * bootstrap/app.php). When no key is configured and the app is not yet
 * installed (no storage/install.lock), it generates a fresh random key,
 * writes a minimal .env (from .env.example with APP_KEY set), and sets
 * config('app.key') for the CURRENT request — the encrypter resolves
 * lazily, so EncryptCookies (which runs after this) picks the key up.
 *
 * The key is generated per installation, never shipped in the install
 * ZIP, and the installer's migrate step re-generates it with
 * `key:generate --force` anyway. Once the app is installed (lock file
 * present) this middleware does nothing — a missing key on an installed
 * app is a real misconfiguration and must still fail loudly.
 */
class EnsureInstallKey
{
    public function handle(Request $request, Closure $next): Response
    {
        if (empty(config('app.key')) && ! file_exists(storage_path('install.lock'))) {
            $envPath = base_path('.env');
            $content = file_exists($envPath)
                ? file_get_contents($envPath)
                : file_get_contents(base_path('.env.example'));

            if ($content !== false) {
                $key = 'base64:'.base64_encode(random_bytes(32));
                if (preg_match('/^APP_KEY=.*$/m', $content)) {
                    $content = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $content);
                } else {
                    $content .= "\nAPP_KEY={$key}\n";
                }
                @file_put_contents($envPath, $content);
                config(['app.key' => $key]);
            }
        }

        return $next($request);
    }
}
