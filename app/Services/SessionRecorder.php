<?php

namespace App\Services;

use App\Models\ActiveSession;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

/**
 * Records and terminates Telegram-style active sessions.
 *
 * - Only hash('sha256', $plainTextToken) is stored — never the raw
 *   token. The plain token is available exactly once, at issue time
 *   (login/register), so recording happens there.
 * - `location` is ALWAYS null: this project has no geo-IP service,
 *   and a location must never be faked.
 * - User-Agent parsing is dependency-free and deterministic.
 */
class SessionRecorder
{
    /**
     * Record a session for a freshly issued token.
     *
     * @param  User|Admin  $owner  Token owner.
     * @param  string  $plainTextToken  The token exactly as issued (`id|secret`).
     * @param  int|null  $tokenId  The personal_access_tokens row id (from NewAccessToken->accessToken).
     */
    public static function record(User|Admin $owner, string $plainTextToken, ?int $tokenId, Request $request): ActiveSession
    {
        $parsed = self::parseUserAgent((string) $request->userAgent());
        $now = now();

        return ActiveSession::create([
            'sessionable_type' => $owner::class,
            'sessionable_id' => $owner->id,
            'personal_access_token_id' => $tokenId,
            'token_hash' => hash('sha256', $plainTextToken),
            'device' => $parsed['device'],
            'platform' => $parsed['platform'],
            'ip_address' => $request->ip(),
            // No geo-IP service exists in this project: always null, never faked.
            'location' => null,
            'user_agent' => $request->userAgent() !== null ? mb_substr((string) $request->userAgent(), 0, 1000) : null,
            'logged_in_at' => $now,
            'last_active_at' => $now,
        ]);
    }

    /**
     * Terminate one session: delete its Sanctum token row (Sanctum
     * then returns 401 for it) and stamp revoked_at.
     */
    public static function terminate(ActiveSession $session): void
    {
        if ($session->personal_access_token_id !== null) {
            PersonalAccessToken::where('id', $session->personal_access_token_id)->delete();
        }

        if ($session->revoked_at === null) {
            $session->revoked_at = now();
            $session->save();
        }
    }

    /** Terminate every session linked to a Sanctum token id (logout path). */
    public static function terminateByTokenId(int $tokenId): void
    {
        foreach (ActiveSession::where('personal_access_token_id', $tokenId)->get() as $session) {
            self::terminate($session);
        }
    }

    /**
     * Terminate all live sessions of an owner except (optionally) one.
     * Returns how many were terminated.
     */
    public static function terminateAllExcept(User|Admin $owner, ?int $exceptSessionId = null): int
    {
        $query = ActiveSession::live()
            ->where('sessionable_type', $owner::class)
            ->where('sessionable_id', $owner->id);

        if ($exceptSessionId !== null) {
            $query->where('id', '!=', $exceptSessionId);
        }

        $count = 0;
        foreach ($query->get() as $session) {
            self::terminate($session);
            $count++;
        }

        return $count;
    }

    /**
     * Find the session record for the request's current token, if any.
     * Never throws and never authenticates anything — it only looks
     * up a record for a token that already resolved (or a bearer
     * token presented on the request). Returns null for public /
     * unauthenticated requests and for actingAs-based test tokens.
     */
    public static function findForRequest(Request $request): ?ActiveSession
    {
        // 1) The resolved token row id (real Bearer tokens).
        try {
            $user = auth('sanctum')->user();
            $token = $user?->currentAccessToken();

            if ($token instanceof PersonalAccessToken && $token->getKey()) {
                $session = ActiveSession::where('personal_access_token_id', $token->getKey())
                    ->whereNull('revoked_at')
                    ->first();

                if ($session) {
                    return $session;
                }
            }
        } catch (Throwable) {
            // actingAs mock tokens and anything unexpected: fall through.
        }

        // 2) Bearer hash (same token the client presents).
        $bearer = $request->bearerToken();

        if (is_string($bearer) && $bearer !== '') {
            return ActiveSession::where('token_hash', hash('sha256', $bearer))
                ->whereNull('revoked_at')
                ->first();
        }

        return null;
    }

    /**
     * Touch last_active_at, at most once per 60 seconds per session.
     * Best-effort: never throws, never affects the response.
     */
    public static function touchActivity(Request $request): void
    {
        try {
            $session = self::findForRequest($request);

            if (! $session) {
                return;
            }

            if ($session->last_active_at !== null && $session->last_active_at->gt(now()->subSeconds(60))) {
                return;
            }

            $session->last_active_at = now();
            $session->save();
        } catch (Throwable) {
            // Activity tracking must never break an API request.
        }
    }

    /**
     * Parse a User-Agent into deterministic Persian device/platform
     * labels. No dependencies.
     *
     * Examples: «کروم در ویندوز», «سافاری در آیفون», «فایرفاکس در لینوکس».
     *
     * @return array{device: string, platform: string, is_mobile: bool}
     */
    public static function parseUserAgent(string $userAgent): array
    {
        $ua = mb_strtolower($userAgent);

        $isMobile = str_contains($ua, 'mobile') || str_contains($ua, 'android')
            || str_contains($ua, 'iphone') || str_contains($ua, 'ipad');

        if ($ua === '') {
            return ['device' => 'دستگاه نامشخص', 'platform' => 'نامشخص', 'is_mobile' => false];
        }

        // OS first: Android UAs contain "linux", iPhone UAs contain "mac os x".
        if (str_contains($ua, 'iphone') || str_contains($ua, 'ipod')) {
            $platform = 'آیفون';
        } elseif (str_contains($ua, 'ipad')) {
            $platform = 'آیپد';
        } elseif (str_contains($ua, 'android')) {
            $platform = 'اندروید';
        } elseif (str_contains($ua, 'windows')) {
            $platform = 'ویندوز';
        } elseif (str_contains($ua, 'mac os x') || str_contains($ua, 'macintosh')) {
            $platform = 'مک';
        } elseif (str_contains($ua, 'linux')) {
            $platform = 'لینوکس';
        } else {
            $platform = 'نامشخص';
        }

        // Browser: Edge UAs contain "chrome", Chrome UAs contain "safari".
        if (str_contains($ua, 'edg/') || str_contains($ua, 'edge/')) {
            $browser = 'اج';
        } elseif (str_contains($ua, 'opr/') || str_contains($ua, 'opera')) {
            $browser = 'اپرا';
        } elseif (str_contains($ua, 'firefox/')) {
            $browser = 'فایرفاکس';
        } elseif (str_contains($ua, 'chrome/')) {
            $browser = 'کروم';
        } elseif (str_contains($ua, 'safari/')) {
            $browser = 'سافاری';
        } else {
            $browser = 'نامشخص';
        }

        if ($browser === 'نامشخص' && $platform === 'نامشخص') {
            $device = 'دستگاه نامشخص';
        } elseif ($browser === 'نامشخص') {
            $device = $platform;
        } elseif ($platform === 'نامشخص') {
            $device = $browser;
        } else {
            $device = $browser.' در '.$platform;
        }

        return ['device' => $device, 'platform' => $platform, 'is_mobile' => $isMobile];
    }

    /** Normalize Persian/Arabic digits to English (mobiles, ids). */
    public static function normalizeDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
