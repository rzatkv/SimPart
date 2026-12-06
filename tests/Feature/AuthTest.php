<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Captcha off by default in tests; the two captcha tests turn it on.
        config(['simpart.captcha.enabled' => false]);
    }

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'رضا',
            'family' => 'کریمی',
            'mobile' => '09123456789',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => true,
        ], $overrides);
    }

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'رضا',
            'family' => 'کریمی',
            'mobile' => '09123456789',
            'password' => 'secret123',
        ], $overrides));
    }

    // ---------- register ----------

    public function test_register_individual_success(): void
    {
        $res = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'national_code' => '0012345678',
            'email' => 'reza@example.com',
        ]));

        $res->assertStatus(201)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.user.mobile', '09123456789')
            ->assertJsonPath('data.user.name', 'رضا')
            ->assertJsonPath('data.user.family', 'کریمی')
            ->assertJsonPath('data.user.account_type', 'individual')
            ->assertJsonStructure(['data' => ['user' => ['id', 'created_at'], 'token']]);

        $user = User::where('mobile', '09123456789')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame('0012345678', $user->national_code);
        $this->assertSame('reza@example.com', $user->email);
    }

    public function test_register_validates_mobile_format(): void
    {
        $res = $this->postJson('/api/v1/auth/register', $this->registerPayload(['mobile' => '12345']));

        $res->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.fields.mobile.0', 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.');
    }

    public function test_register_normalizes_persian_digits(): void
    {
        $res = $this->postJson('/api/v1/auth/register', $this->registerPayload(['mobile' => '۰۹۱۲۳۴۵۶۷۸۹']));

        $res->assertStatus(201);
        $this->assertNotNull(User::where('mobile', '09123456789')->first());
    }

    public function test_register_requires_terms(): void
    {
        $payload = $this->registerPayload();
        unset($payload['terms']);

        $this->postJson('/api/v1/auth/register', $payload)
            ->assertStatus(400)
            ->assertJsonPath('error.fields.terms.0', 'پذیرش قوانین و شرایط الزامی است.');
    }

    public function test_register_password_min_and_confirmation(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registerPayload(['password' => '123', 'password_confirmation' => '123']))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.password.0', 'رمز عبور باید حداقل ۶ کاراکتر باشد.');

        $this->postJson('/api/v1/auth/register', $this->registerPayload(['password_confirmation' => 'different']))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.password.0', 'تکرار رمز عبور با رمز عبور مطابقت ندارد.');
    }

    public function test_register_duplicate_mobile_returns_409(): void
    {
        $this->createUser();

        $this->postJson('/api/v1/auth/register', $this->registerPayload())
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ALREADY_REGISTERED')
            ->assertJsonPath('error.message', 'با این شماره موبایل قبلاً ثبت‌نام شده است؛ وارد شوید.');
    }

    public function test_register_national_code_must_be_10_digits_when_present(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registerPayload(['national_code' => '123']))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.national_code.0', 'کد ملی باید ۱۰ رقم باشد.');
    }

    public function test_register_legal_requires_company_fields(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registerPayload(['account_type' => 'legal']))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.company_name.0', 'نام شرکت را وارد کنید.');

        $res = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'account_type' => 'legal',
            'company_name' => 'شرکت نمونه',
            'company_national_id' => '14001234567',
            'representative_name' => 'علی',
            'representative_family' => 'احمدی',
            'representative_national_code' => '0012345678',
        ]));

        $res->assertStatus(201)->assertJsonPath('data.user.account_type', 'legal');
    }

    // ---------- captcha ----------

    public function test_captcha_wrong_code_returns_422(): void
    {
        config(['simpart.captcha.enabled' => true]);

        $captcha = $this->getJson('/api/v1/auth/captcha')
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['data' => ['key', 'image']]);

        $key = $captcha->json('data.key');
        $this->assertStringStartsWith('data:image/png;base64,', $captcha->json('data.image'));

        $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'captcha_key' => $key,
            'captcha_code' => '00000',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_CAPTCHA')
            ->assertJsonPath('error.message', 'کد امنیتی اشتباه است.');
    }

    public function test_captcha_right_code_registers(): void
    {
        config(['simpart.captcha.enabled' => true]);

        $key = $this->getJson('/api/v1/auth/captcha')->json('data.key');
        $code = Cache::get('captcha:'.$key);
        $this->assertNotNull($code, 'captcha code should be in cache under captcha:{key}');

        $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'captcha_key' => $key,
            'captcha_code' => $code,
        ]))->assertStatus(201);
    }

    // ---------- login ----------

    public function test_login_success(): void
    {
        $this->createUser();

        $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'secret123'])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.user.mobile', '09123456789')
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_login_unknown_mobile_401(): void
    {
        $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'secret123'])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED')
            ->assertJsonPath('error.message', 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.');
    }

    public function test_login_wrong_password_401(): void
    {
        $this->createUser();

        $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'wrongpass'])
            ->assertStatus(401)
            ->assertJsonPath('error.message', 'رمز عبور اشتباه است.');
    }

    public function test_login_invalid_mobile_format_400(): void
    {
        $this->postJson('/api/v1/auth/login', ['mobile' => '123', 'password' => 'secret123'])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'شماره موبایل معتبر نیست.');
    }

    public function test_login_rate_limited_after_five_failures(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'wrongpass'])
                ->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'wrongpass'])
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    // ---------- logout / me ----------

    public function test_logout_revokes_current_token(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('data.message', 'با موفقیت خارج شدید.');

        // The token row is gone from the DB; force the auth manager to
        // re-resolve (it caches the guard per app instance, and the test
        // reuses one app for both requests — production is one process
        // per request, so this is test-only).
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        $this->app->forgetInstance('auth');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_me_returns_user_and_requires_token(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth')->plainTextToken;

        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.user.mobile', '09123456789')
            ->assertJsonPath('data.user.name', 'رضا');
    }

    public function test_update_me_accepts_email_only(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/v1/auth/me', [
                'email' => 'new@example.com',
                'name' => 'تغییر کرده',
                'mobile' => '09999999999',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user.email', 'new@example.com');

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('رضا', $user->name, 'name must not change via PATCH /me');
        $this->assertSame('09123456789', $user->mobile, 'mobile must not change via PATCH /me');
    }

    public function test_update_me_validates_email(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/v1/auth/me', ['email' => 'not-an-email'])
            ->assertStatus(400)
            ->assertJsonPath('error.fields.email.0', 'نشانی ایمیل معتبر نیست.');
    }

    // ---------- change password ----------

    public function test_change_password_success(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/password', [
                'current_password' => 'secret123',
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.message', 'رمز عبور تغییر کرد.');

        $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'newpass456'])
            ->assertStatus(200);
        $this->postJson('/api/v1/auth/login', ['mobile' => '09123456789', 'password' => 'secret123'])
            ->assertStatus(401);
    }

    public function test_change_password_wrong_current_400(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/password', [
                'current_password' => 'wrong',
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertStatus(400)
            ->assertJsonPath('error.message', 'رمز عبور فعلی اشتباه است.');
    }
}
