<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\AdminLoginThrottle;
use App\Http\Middleware\SecureHeaders;
use App\Models\AdminAuditLog;
use App\Rules\AdminPasswordRule;
use App\Services\TotpService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

/**
 * Admin security expansion: TOTP setup/verify/disable, audit-log list,
 * password rule, login throttle and secure headers.
 *
 * The audit-log LIST is tested with rows inserted directly: the
 * AdminAuditLog middleware itself is wired by the coordinator at
 * integration, so end-to-end logging is verified then, not here.
 * Runs at integration, after the coordinator wires
 * routes/api/admin-expansion.php into routes/api.php.
 */
class SecurityExpansionTest extends AdminTestCase
{
    public function test_totp_setup_verify_and_disable_flow(): void
    {
        $admin = $this->loginAs('admin');

        $setup = $this->postJson('/api/v1/admin/security/totp/setup')->assertOk();

        $secret = $setup->json('data.secret');
        $this->assertNotEmpty($secret);
        $this->assertStringStartsWith('otpauth://totp/', $setup->json('data.otpauth_url'));
        $this->assertNotNull($admin->fresh()->totp_secret);

        // Wrong code is rejected.
        $this->postJson('/api/v1/admin/security/totp/verify', ['code' => '000000'])
            ->assertStatus(400);

        // The current real code verifies (same algorithm as the server).
        $code = TotpService::codeAt(
            TotpService::base32Decode($secret),
            (int) floor(time() / TotpService::STEP_SECONDS)
        );

        $this->postJson('/api/v1/admin/security/totp/verify', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.message', 'احراز هویت دو مرحله‌ای فعال شد.');
        $this->assertNotNull($admin->fresh()->totp_enabled_at);

        $this->postJson('/api/v1/admin/security/totp/disable')
            ->assertOk()
            ->assertJsonPath('data.message', 'احراز هویت دو مرحله‌ای غیرفعال شد.');
        $this->assertNull($admin->fresh()->totp_secret);
        $this->assertNull($admin->fresh()->totp_enabled_at);
    }

    public function test_totp_verify_without_setup_is_rejected(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/v1/admin/security/totp/verify', ['code' => '123456'])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_audit_logs_list_with_filters(): void
    {
        $admin = $this->loginAs('admin');

        AdminAuditLog::create([
            'admin_id' => $admin->id,
            'method' => 'GET',
            'path' => '/api/v1/admin/campaigns',
            'status' => 200,
            'ip' => '127.0.0.1',
        ]);
        AdminAuditLog::create([
            'admin_id' => null,
            'method' => 'POST',
            'path' => '/api/v1/admin/login',
            'status' => 401,
            'ip' => '127.0.0.1',
        ]);

        $response = $this->getJson('/api/v1/admin/security/audit-logs')->assertOk();
        $this->assertSame(2, $response->json('data.meta.total'));

        $filtered = $this->getJson('/api/v1/admin/security/audit-logs?status=401')->assertOk();
        $this->assertSame(1, $filtered->json('data.meta.total'));
        $this->assertSame('/api/v1/admin/login', $filtered->json('data.data.0.path'));

        // Viewers cannot read audit logs.
        $this->loginAs('viewer');
        $this->getJson('/api/v1/admin/security/audit-logs')->assertForbidden();
    }

    public function test_admin_password_rule_requires_10_chars_letters_and_digits(): void
    {
        $passes = fn (string $value): bool => Validator::make(
            ['password' => $value],
            ['password' => new AdminPasswordRule()]
        )->passes();

        $this->assertFalse($passes('Short1'));
        $this->assertFalse($passes('longpasswordonly'));
        $this->assertFalse($passes('1234567890'));
        $this->assertTrue($passes('Passw0rd12'));
    }

    public function test_login_throttle_locks_after_5_failed_attempts(): void
    {
        Route::post('/_test/admin-login', fn () => response()->json([
            'ok' => false, 'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'خطا'],
        ], 401))->middleware(AdminLoginThrottle::class);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/_test/admin-login', ['email' => 'admin@simpart.local'])
                ->assertUnauthorized();
        }

        $this->postJson('/_test/admin-login', ['email' => 'admin@simpart.local'])
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    public function test_secure_headers_middleware_sets_security_headers(): void
    {
        Route::get('/_test/secure', fn () => response()->json(['ok' => true]))
            ->middleware(SecureHeaders::class);

        $response = $this->getJson('/_test/secure')->assertOk();

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertNotEmpty($response->headers->get('Referrer-Policy'));
        $this->assertNotEmpty($response->headers->get('Permissions-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }
}
