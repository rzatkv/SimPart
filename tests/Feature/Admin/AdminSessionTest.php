<?php

namespace Tests\Feature\Admin;

use App\Models\ActiveSession;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Admin\AdminTestCase;

class AdminSessionTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['simpart.captcha.enabled' => false]);
    }

    private function createUser(string $mobile, string $name = 'رضا'): User
    {
        return User::create([
            'name' => $name,
            'family' => 'کریمی',
            'mobile' => $mobile,
            'password' => 'secret123',
        ]);
    }

    /** Real HTTP user login; returns the issued plain-text token. */
    private function loginUser(string $mobile): string
    {
        $res = $this->postJson('/api/v1/auth/login', ['mobile' => $mobile, 'password' => 'secret123']);
        $res->assertStatus(200);

        return $res->json('data.token');
    }

    private function makeAdminWithPassword(string $role = 'admin'): \App\Models\Admin
    {
        $admin = $this->makeAdmin($role);
        $admin->password = Hash::make('secret123');
        $admin->save();

        return $admin;
    }

    // ---------- list ----------

    public function test_admin_list_shows_all_users_sessions(): void
    {
        $this->createUser('09123456789', 'رضا');
        $this->createUser('09111111111', 'سارا');
        $this->loginUser('09123456789');
        $this->loginUser('09111111111');

        $this->loginAs('admin');

        $res = $this->getJson('/api/v1/admin/sessions');
        $res->assertStatus(200)->assertJsonPath('ok', true);

        $sessions = $res->json('data.sessions');
        $this->assertCount(2, $sessions);
        $this->assertSame('09123456789', collect($sessions)->firstWhere('user.mobile', '09123456789')['user']['mobile']);
        $this->assertArrayHasKey('meta', $res->json('data'));
        $this->assertSame(2, $res->json('data.meta.total'));
        $this->assertSame('رضا کریمی', collect($sessions)->firstWhere('user.mobile', '09123456789')['user']['name']);
    }

    public function test_admin_list_filters_by_numeric_user_id(): void
    {
        $userA = $this->createUser('09123456789', 'رضا');
        $this->createUser('09111111111', 'سارا');
        $this->loginUser('09123456789');
        $this->loginUser('09111111111');

        $this->loginAs('admin');

        $res = $this->getJson('/api/v1/admin/sessions?user_id='.$userA->id);
        $sessions = $res->json('data.sessions');
        $this->assertCount(1, $sessions);
        $this->assertSame('09123456789', $sessions[0]['user']['mobile']);
    }

    public function test_admin_list_filters_by_mobile_as_user_id(): void
    {
        $this->createUser('09123456789', 'رضا');
        $this->createUser('09111111111', 'سارا');
        $this->loginUser('09123456789');
        $this->loginUser('09111111111');

        $this->loginAs('admin');

        // The admin frontend sends the mobile as `user_id`.
        $res = $this->getJson('/api/v1/admin/sessions?user_id=09111111111');
        $sessions = $res->json('data.sessions');
        $this->assertCount(1, $sessions);
        $this->assertSame('09111111111', $sessions[0]['user']['mobile']);
        $this->assertSame(1, $res->json('data.meta.total'));
    }

    public function test_admin_list_filters_by_q_name_and_mobile(): void
    {
        $this->createUser('09123456789', 'رضا');
        $this->createUser('09111111111', 'سارا');
        $this->loginUser('09123456789');
        $this->loginUser('09111111111');

        $this->loginAs('admin');

        $this->assertCount(1, $this->getJson('/api/v1/admin/sessions?q=سارا')->json('data.sessions'));
        $this->assertCount(1, $this->getJson('/api/v1/admin/sessions?q=09123456789')->json('data.sessions'));
        $this->assertCount(0, $this->getJson('/api/v1/admin/sessions?q=ناموجود')->json('data.sessions'));
    }

    // ---------- terminate ----------

    public function test_admin_terminate_makes_user_token_401_and_removes_from_list(): void
    {
        $this->createUser('09123456789');
        $token = $this->loginUser('09123456789');
        $session = ActiveSession::where('token_hash', hash('sha256', $token))->firstOrFail();

        $admin = $this->loginAs('admin');

        $this->deleteJson('/api/v1/admin/sessions/'.$session->id)
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->assertCount(0, $this->getJson('/api/v1/admin/sessions')->json('data.sessions'));

        // Audit: the admin.audit middleware logged this termination.
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $admin->id,
            'method' => 'DELETE',
            'path' => '/api/v1/admin/sessions/'.$session->id,
            'status' => 200,
        ]);
    }

    public function test_admin_terminate_unknown_session_returns_404(): void
    {
        $this->loginAs('admin');

        $this->deleteJson('/api/v1/admin/sessions/999999')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'SESSION_NOT_FOUND');
    }

    public function test_admin_terminate_user_by_numeric_id(): void
    {
        $user = $this->createUser('09123456789');
        $token1 = $this->loginUser('09123456789');
        $token2 = $this->loginUser('09123456789');

        $this->loginAs('admin');

        $this->postJson('/api/v1/admin/sessions/terminate-user/'.$user->id)
            ->assertStatus(200)
            ->assertJsonPath('data.terminated_count', 2);

        foreach ([$token1, $token2] as $token) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson('/api/v1/auth/me')->assertStatus(401);
        }
        $this->assertCount(0, $this->getJson('/api/v1/admin/sessions')->json('data.sessions'));
    }

    public function test_admin_terminate_user_by_mobile(): void
    {
        $this->createUser('09123456789');
        $token = $this->loginUser('09123456789');

        $this->loginAs('admin');

        // The admin frontend sends the mobile as the userId.
        $this->postJson('/api/v1/admin/sessions/terminate-user/09123456789')
            ->assertStatus(200)
            ->assertJsonPath('data.terminated_count', 1);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_admin_terminate_unknown_user_returns_404(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/v1/admin/sessions/terminate-user/999999')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->postJson('/api/v1/admin/sessions/terminate-user/09000000000')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    // ---------- role gating ----------

    public function test_non_admin_roles_get_403_on_admin_session_endpoints(): void
    {
        $this->createUser('09123456789');
        $token = $this->loginUser('09123456789');
        $session = ActiveSession::where('token_hash', hash('sha256', $token))->firstOrFail();
        $userId = User::where('mobile', '09123456789')->value('id');

        foreach (['manager', 'support', 'viewer'] as $role) {
            $this->loginAs($role);

            $this->getJson('/api/v1/admin/sessions')
                ->assertStatus(403)
                ->assertJsonPath('error.code', 'FORBIDDEN');
            $this->deleteJson('/api/v1/admin/sessions/'.$session->id)
                ->assertStatus(403)
                ->assertJsonPath('error.code', 'FORBIDDEN');
            $this->postJson('/api/v1/admin/sessions/terminate-user/'.$userId)
                ->assertStatus(403)
                ->assertJsonPath('error.code', 'FORBIDDEN');
        }
    }

    public function test_admin_sessions_require_authentication(): void
    {
        $this->getJson('/api/v1/admin/sessions')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    // ---------- admin login records a session too ----------

    public function test_admin_login_records_session_with_hashed_token(): void
    {
        $admin = $this->makeAdminWithPassword('admin');

        $res = $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ]);
        $res->assertStatus(200);
        $token = $res->json('data.token');

        $session = ActiveSession::where('sessionable_type', \App\Models\Admin::class)
            ->where('sessionable_id', $admin->id)
            ->firstOrFail();

        $this->assertSame(hash('sha256', $token), $session->token_hash);
        $this->assertNull($session->location);
        $this->assertNull($session->revoked_at);
    }

    public function test_admin_logout_marks_session_revoked(): void
    {
        $admin = $this->makeAdminWithPassword('admin');

        $token = $this->postJson('/api/v1/admin/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/logout')
            ->assertStatus(200);

        $session = ActiveSession::where('token_hash', hash('sha256', $token))->firstOrFail();
        $this->assertNotNull($session->revoked_at);
    }
}
