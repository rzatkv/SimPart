<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Http\Requests\Api\Auth\UpdateProfileRequest;
use App\Models\User;
use App\Services\SessionRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/register — public.
     * rond.ir fields: mobile, name, family, national_code (opt), email (opt),
     * province -> city, password, captcha, terms. Legal accounts add the
     * company + representative sections.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $this->verifyCaptcha($request);

        $data = $request->validated();

        if (User::where('mobile', $data['mobile'])->exists()) {
            return $this->error('ALREADY_REGISTERED', 'با این شماره موبایل قبلاً ثبت‌نام شده است؛ وارد شوید.', 409);
        }

        $user = User::create([
            'name' => $data['name'],
            'family' => $data['family'] ?? null,
            'mobile' => $data['mobile'],
            'national_code' => $data['national_code'] ?? null,
            'email' => $data['email'] ?? null,
            'province_id' => $data['province_id'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'account_type' => $data['account_type'] ?? 'individual',
            'company_name' => $data['company_name'] ?? null,
            'company_national_id' => $data['company_national_id'] ?? null,
            'representative_name' => $data['representative_name'] ?? null,
            'representative_family' => $data['representative_family'] ?? null,
            'representative_national_code' => $data['representative_national_code'] ?? null,
            'password' => $data['password'],
        ]);

        $newToken = $user->createToken('auth');
        $token = $newToken->plainTextToken;
        $this->recordSession($user, $newToken, $request);

        return response()->json([
            'ok' => true,
            'data' => [
                'user' => $this->userArray($user),
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * POST /api/v1/auth/login — public.
     * Rate-limited: 5 failed attempts / minute per IP + mobile.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $this->verifyCaptcha($request);

        $data = $request->validated();
        $key = 'login:'.$request->ip().':'.$data['mobile'];
        $limit = config('simpart.login_rate_limit', ['max_attempts' => 5, 'decay_minutes' => 1]);

        if (RateLimiter::tooManyAttempts($key, $limit['max_attempts'])) {
            return $this->error(
                'TOO_MANY_REQUESTS',
                'تعداد تلاش‌های ناموفق زیاد است؛ لطفاً چند دقیقه دیگر دوباره تلاش کنید.',
                429
            );
        }

        $user = User::where('mobile', $data['mobile'])->first();

        if (! $user) {
            RateLimiter::hit($key, $limit['decay_minutes'] * 60);

            return $this->error('UNAUTHENTICATED', 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.', 401);
        }

        if (! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, $limit['decay_minutes'] * 60);

            return $this->error('UNAUTHENTICATED', 'رمز عبور اشتباه است.', 401);
        }

        RateLimiter::clear($key);

        $newToken = $user->createToken('auth');
        $token = $newToken->plainTextToken;
        $this->recordSession($user, $newToken, $request);

        return response()->json([
            'ok' => true,
            'data' => [
                'user' => $this->userArray($user),
                'token' => $token,
            ],
        ]);
    }

    /**
     * POST /api/v1/auth/logout — Sanctum. Revokes the current token only.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $token = $user->currentAccessToken();

        if ($token) {
            // Mark the session revoked as well as deleting the token.
            // Guarded: actingAs mock tokens (tests) have no real id/row.
            try {
                SessionRecorder::terminateByTokenId((int) $token->getKey());
            } catch (\Throwable) {
                // No real token row to revoke.
            }

            try {
                $token->delete();
            } catch (\Throwable) {
                // No real token row to delete.
            }
        }

        return response()->json([
            'ok' => true,
            'data' => ['message' => 'با موفقیت خارج شدید.'],
        ]);
    }

    /**
     * GET /api/v1/auth/me — Sanctum.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $data = ['user' => $this->userArray($user)];

        // orders/ads counts only exist once those agents' tables land.
        if (Schema::hasTable('orders')) {
            $data['user']['orders_count'] = DB::table('orders')->where('user_id', $user->id)->count();
        }
        if (Schema::hasTable('ads')) {
            $data['user']['ads_count'] = DB::table('ads')->where('user_id', $user->id)->count();
        }

        return response()->json(['ok' => true, 'data' => $data]);
    }

    /**
     * PATCH /api/v1/auth/me — Sanctum. Email ONLY (all other profile
     * fields are disabled on rond.ir); other fields are ignored.
     */
    public function updateMe(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $data = $request->validated();

        if (array_key_exists('email', $data)) {
            $user->email = $data['email'];
            $user->save();
        }

        return response()->json([
            'ok' => true,
            'data' => ['user' => $this->userArray($user->fresh())],
        ]);
    }

    /**
     * POST /api/v1/auth/password — Sanctum. Change password.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $this->requireUser($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'رمز عبور فعلی اشتباه است.',
                    'fields' => ['current_password' => ['رمز عبور فعلی اشتباه است.']],
                ],
            ], 400);
        }

        $user->password = $data['password'];
        $user->save();

        return response()->json([
            'ok' => true,
            'data' => ['message' => 'رمز عبور تغییر کرد.'],
        ]);
    }

    /**
     * GET /api/v1/auth/captcha — public.
     * Returns a 5-digit PNG (data URI) + key; the code lives in cache for
     * 5 minutes under `captcha:{key}`.
     */
    public function captcha(): JsonResponse
    {
        $length = (int) config('simpart.captcha.length', 5);
        $code = (string) random_int(10 ** ($length - 1), 10 ** $length - 1);
        $key = Str::random(32);

        Cache::put('captcha:'.$key, $code, (int) config('simpart.captcha.ttl_seconds', 300));

        return response()->json([
            'ok' => true,
            'data' => [
                'key' => $key,
                'image' => 'data:image/png;base64,'.base64_encode($this->renderCaptchaImage($code)),
            ],
        ]);
    }

    /**
     * Verify the captcha on register/login, only when the feature is on.
     * Wrong code -> 422 (not a field-validation 400: the code itself was
     * well-formed, it just did not match). Codes are single-use.
     */
    protected function verifyCaptcha(Request $request): void
    {
        if (! config('simpart.captcha.enabled')) {
            return;
        }

        $key = (string) $request->input('captcha_key', '');
        $given = (string) $request->input('captcha_code', '');
        $expected = Cache::get('captcha:'.$key);

        if ($key === '' || $given === '' || $expected === null || ! hash_equals((string) $expected, $given)) {
            abort(response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'INVALID_CAPTCHA',
                    'message' => 'کد امنیتی اشتباه است.',
                    'fields' => ['captcha_code' => ['کد امنیتی اشتباه است.']],
                ],
            ], 422));
        }

        Cache::forget('captcha:'.$key);
    }

    /**
     * Record the Telegram-style active session for a freshly issued
     * token (hash only — never the raw token). Best-effort: a session
     * record failure must never break login/register.
     */
    protected function recordSession(User $user, \Laravel\Sanctum\NewAccessToken $newToken, Request $request): void
    {
        try {
            SessionRecorder::record(
                $user,
                $newToken->plainTextToken,
                $newToken->accessToken->getKey(),
                $request
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Resolve the Sanctum user for a protected action. Returns the user, or
     * the spec 401 envelope (the routes deliberately skip `auth:sanctum`
     * middleware — see routes/api/auth.php).
     */
    protected function requireUser(Request $request): User|JsonResponse
    {
        $user = auth('sanctum')->user();

        if (! $user) {
            return $this->error('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401);
        }

        $request->setUserResolver(fn () => $user);

        return $user;
    }

    /** Public user shape (never includes the password hash). */
    protected function userArray(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'family' => $user->family,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'national_code' => $user->national_code,
            'account_type' => $user->account_type,
            'company_name' => $user->company_name,
            'company_national_id' => $user->company_national_id,
            'representative_name' => $user->representative_name,
            'representative_family' => $user->representative_family,
            'representative_national_code' => $user->representative_national_code,
            'province_id' => $user->province_id,
            'city_id' => $user->city_id,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    protected function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }

    /** Render a 5-digit code as a noisy PNG (GD). */
    protected function renderCaptchaImage(string $code): string
    {
        $width = 180;
        $height = 64;
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 248, 250, 252);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);

        // Noise: random lines + dots.
        for ($i = 0; $i < 6; $i++) {
            $c = imagecolorallocate($img, random_int(180, 220), random_int(180, 220), random_int(180, 220));
            imageline($img, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $c);
        }
        for ($i = 0; $i < 120; $i++) {
            $c = imagecolorallocate($img, random_int(150, 210), random_int(150, 210), random_int(150, 210));
            imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $c);
        }

        $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
        $digits = str_split($code);
        $x = 14;
        foreach ($digits as $digit) {
            $color = imagecolorallocate($img, random_int(30, 90), random_int(30, 90), random_int(30, 90));
            $angle = random_int(-12, 12);
            $y = random_int(42, 50);
            if (is_file($font)) {
                imagettftext($img, 30, $angle, $x, $y, $color, $font, $digit);
            } else {
                imagestring($img, 5, $x, 12, $digit, $color);
            }
            $x += 30;
        }

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return $png;
    }
}
