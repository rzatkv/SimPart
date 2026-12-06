<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Admin auth: login / me / logout / change-password + the role gate.
 * Real Bearer tokens exercise the `admin` Sanctum guard; the actingAs
 * test exercises the `sanctum`/default-guard fallback EnsureAdmin
 * shares with BE-RES's AdminBaseController.
 */
class AdminAuthTest extends AdminTestCase
{
    private function makeAdminWithPassword(string $role = 'admin', string $password = 'secret123'): Admin
    {
        $admin = $this->makeAdmin($role);
        $admin->password = $password;
        $admin->save();

        return $admin;
    }

    // ---------- login ----------

    public function test_login_success_returns_admin_and_token(): void
    {
        $admin = $this->makeAdminWithPassword('admin');

        $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.admin.id', $admin->id)
            ->assertJsonPath('data.admin.email', $admin->email)
            ->assertJsonPath('data.admin.role', 'admin')
            ->assertJsonStructure(['data' => ['admin' => ['id', 'name', 'email', 'role'], 'token']]);
    }

    public function test_login_returns_each_role_value(): void
    {
        foreach (['manager', 'support', 'viewer'] as $role) {
            $admin = $this->makeAdminWithPassword($role);

            $this->postJson('/api/v1/admin/login', [
                'email' => $admin->email,
                'password' => 'secret123',
            ])
                ->assertStatus(200)
                ->assertJsonPath('data.admin.role', $role);
        }
    }

    public function test_login_wrong_password_401(): void
    {
        $admin = $this->makeAdminWithPassword();

        $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'wrongpass',
        ])
            ->assertStatus(401)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_login_unknown_email_401(): void
    {
        $this->postJson('/api/v1/admin/login', [
            'email' => 'nobody@simpart.local',
            'password' => 'secret123',
        ])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_login_inactive_admin_403(): void
    {
        $admin = $this->makeAdminWithPassword();
        $admin->update(['is_active' => false]);

        $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])
            ->assertStatus(403)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_login_validates_email_and_password(): void
    {
        $this->postJson('/api/v1/admin/login', ['password' => 'secret123'])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.fields.email.0', 'ایمیل را وارد کنید.');
    }

    // ---------- me ----------

    public function test_me_with_token_returns_admin(): void
    {
        $admin = $this->makeAdminWithPassword('manager');
        $token = $admin->createToken('admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/me')
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.admin.email', $admin->email)
            ->assertJsonPath('data.admin.role', 'manager');
    }

    public function test_me_without_token_401(): void
    {
        $this->getJson('/api/v1/admin/me')
            ->assertStatus(401)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_me_with_user_token_401(): void
    {
        // Cross-guard isolation: a regular user's Sanctum token must
        // never authenticate as an admin.
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_me_with_inactive_admin_token_403(): void
    {
        // Hardening: deactivation must revoke live tokens too, not just
        // block the next login.
        $admin = $this->makeAdminWithPassword();
        $token = $admin->createToken('admin')->plainTextToken;
        $admin->update(['is_active' => false]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/me')
            ->assertStatus(403)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'FORBIDDEN')
            ->assertJsonPath('error.message', 'حساب کاربری شما غیرفعال است.');
    }

    public function test_me_with_acting_as_admin(): void
    {
        $admin = $this->loginAs('support');

        $this->getJson('/api/v1/admin/me')
            ->assertStatus(200)
            ->assertJsonPath('data.admin.id', $admin->id)
            ->assertJsonPath('data.admin.role', 'support');
    }

    // ---------- logout ----------

    public function test_logout_revokes_current_token(): void
    {
        $admin = $this->makeAdminWithPassword();
        $token = $admin->createToken('admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/logout')
            ->assertStatus(200)
            ->assertJsonPath('data.message', 'با موفقیت خارج شدید.');

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $admin->id]);
        $this->app->forgetInstance('auth');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/admin/me')
            ->assertStatus(401);
    }

    // ---------- change password ----------

    public function test_change_password_success(): void
    {
        $admin = $this->makeAdminWithPassword();
        $token = $admin->createToken('admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/change-password', [
                'current_password' => 'secret123',
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.message', 'رمز عبور تغییر کرد.');

        $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'newpass456',
        ])->assertStatus(200);

        $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertStatus(401);
    }

    public function test_change_password_wrong_current_400(): void
    {
        $admin = $this->makeAdminWithPassword();
        $token = $admin->createToken('admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/change-password', [
                'current_password' => 'wrong',
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'رمز عبور فعلی اشتباه است.');
    }

    // ---------- role gate ----------

    public function test_role_middleware_allows_admin_and_forbids_viewer(): void
    {
        Route::middleware(['admin.auth', 'admin.role:admin'])
            ->get('/_test-admin-only', fn () => response()->json(['ok' => true]));

        $this->loginAs('viewer');
        $this->getJson('/_test-admin-only')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->loginAs('admin');
        $this->getJson('/_test-admin-only')->assertStatus(200);
    }

    public function test_role_middleware_accepts_comma_list_parameter(): void
    {
        Route::middleware(['admin.auth', 'admin.role:admin,manager'])
            ->get('/_test-admin-manager', fn () => response()->json(['ok' => true]));

        $this->loginAs('manager');
        $this->getJson('/_test-admin-manager')->assertStatus(200);

        $this->loginAs('support');
        $this->getJson('/_test-admin-manager')->assertStatus(403);
    }

    public function test_role_middleware_rejects_inactive_admin(): void
    {
        Route::middleware(['admin.auth', 'admin.role:admin'])
            ->get('/_test-admin-only-2', fn () => response()->json(['ok' => true]));

        $admin = $this->loginAs('admin');
        $admin->update(['is_active' => false]);

        $this->getJson('/_test-admin-only-2')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN')
            ->assertJsonPath('error.message', 'حساب کاربری شما غیرفعال است.');
    }
}
