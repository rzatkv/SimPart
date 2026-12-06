<?php

namespace Tests\Feature;

use App\Models\ActiveSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['simpart.captcha.enabled' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createUser(string $mobile = '09123456789'): User
    {
        return User::create([
            'name' => 'رضا',
            'family' => 'کریمی',
            'mobile' => $mobile,
            'password' => 'secret123',
        ]);
    }

    /** Real HTTP login; returns the issued plain-text token. */
    private function login(string $mobile = '09123456789', string $userAgent = 'test-agent'): string
    {
        $res = $this->withHeader('User-Agent', $userAgent)
            ->postJson('/api/v1/auth/login', ['mobile' => $mobile, 'password' => 'secret123']);

        $res->assertStatus(200);

        return $res->json('data.token');
    }

    private function register(string $mobile = '09123456789'): string
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'رضا',
            'family' => 'کریمی',
            'mobile' => $mobile,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => true,
        ]);

        $res->assertStatus(201);

        return $res->json('data.token');
    }

    // ---------- recording ----------

    public function test_register_creates_session_with_hashed_token_only(): void
    {
        $token = $this->register();

        $user = User::where('mobile', '09123456789')->firstOrFail();

        $sessions = ActiveSession::where('sessionable_type', User::class)
            ->where('sessionable_id', $user->id)
            ->get();

        $this->assertCount(1, $sessions);

        $session = $sessions->first();
        $this->assertSame(hash('sha256', $token), $session->token_hash);
        $this->assertNull($session->location);
        $this->assertNotNull($session->logged_in_at);
        $this->assertNotNull($session->last_active_at);
        $this->assertNull($session->revoked_at);

        // The plain token is stored NOWHERE: not in active_sessions,
        // not in personal_access_tokens (Sanctum stores its own hash).
        $this->assertSame(0, DB::table('active_sessions')->where('token_hash', $token)->count());
        $this->assertSame(0, DB::table('personal_access_tokens')->where('token', $token)->count());
        $this->assertNotSame($token, $session->token_hash);
    }

    public function test_login_records_device_and_platform_from_user_agent(): void
    {
        $this->createUser();
        $chromeWindows = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
        $this->login(userAgent: $chromeWindows);

        $session = ActiveSession::firstOrFail();
        $this->assertSame('کروم در ویندوز', $session->device);
        $this->assertSame('ویندوز', $session->platform);

        $android = 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36';
        $this->login(userAgent: $android);

        $session = ActiveSession::orderByDesc('id')->firstOrFail();
        $this->assertSame('کروم در اندروید', $session->device);
        $this->assertSame('اندروید', $session->platform);
    }

    // ---------- list ----------

    public function test_list_shows_own_sessions_only_with_current_first(): void
    {
        $this->createUser('09123456789');
        $this->createUser('09111111111');

        $tokenA = $this->login('09123456789');
        $tokenB = $this->login('09111111111');
        $tokenA2 = $this->login('09123456789');

        $res = $this->withHeader('Authorization', 'Bearer '.$tokenA2)
            ->getJson('/api/v1/auth/sessions');

        $res->assertStatus(200)->assertJsonPath('ok', true);
        $sessions = $res->json('data.sessions');
        $this->assertCount(2, $sessions);
        // Current session first.
        $this->assertTrue($sessions[0]['is_current']);
        $this->assertFalse($sessions[1]['is_current']);
        // The other user's session is not listed.
        $otherId = ActiveSession::where('sessionable_id', User::where('mobile', '09111111111')->first()->id)->value('id');
        $this->assertNotContains($otherId, array_column($sessions, 'id'));
        $this->assertArrayHasKey('device', $sessions[0]);
        $this->assertArrayHasKey('location', $sessions[0]);
        $this->assertNull($sessions[0]['location']);
    }

    public function test_list_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/sessions')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    // ---------- terminate one ----------

    public function test_terminate_one_makes_that_token_401_and_removes_it_from_list(): void
    {
        $this->createUser();
        $token1 = $this->login();
        $token2 = $this->login();

        $session1 = ActiveSession::where('token_hash', hash('sha256', $token1))->firstOrFail();

        $this->withHeader('Authorization', 'Bearer '.$token2)
            ->deleteJson('/api/v1/auth/sessions/'.$session1->id)
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        // The terminated token is dead. forgetInstance('auth'): the auth
        // manager caches the guard per app instance in tests (see the
        // existing AuthTest logout test); production is one process per
        // request, so this is test-only.
        $this->app->forgetInstance('auth');
        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        // ...and gone from the list (queried with the surviving token).
        $list = $this->withHeader('Authorization', 'Bearer '.$token2)
            ->getJson('/api/v1/auth/sessions')
            ->json('data.sessions');
        $this->assertCount(1, $list);
        $this->assertNotContains($session1->id, array_column($list, 'id'));

        // The surviving token still works.
        $this->withHeader('Authorization', 'Bearer '.$token2)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200);
    }

    public function test_terminate_other_users_session_returns_404(): void
    {
        $this->createUser('09123456789');
        $this->createUser('09111111111');

        $tokenA = $this->login('09123456789');
        $tokenB = $this->login('09111111111');

        $sessionB = ActiveSession::where('token_hash', hash('sha256', $tokenB))->firstOrFail();

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->deleteJson('/api/v1/auth/sessions/'.$sessionB->id)
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'SESSION_NOT_FOUND');

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->deleteJson('/api/v1/auth/sessions/999999')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'SESSION_NOT_FOUND');
    }

    public function test_terminating_current_session_is_allowed(): void
    {
        $this->createUser();
        $token = $this->login();

        $session = ActiveSession::where('token_hash', hash('sha256', $token))->firstOrFail();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/auth/sessions/'.$session->id)
            ->assertStatus(200);

        $this->app->forgetInstance('auth');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    // ---------- terminate others ----------

    public function test_terminate_others_keeps_current_token_working(): void
    {
        $this->createUser();
        $token1 = $this->login();
        $token2 = $this->login();
        $token3 = $this->login();

        $res = $this->withHeader('Authorization', 'Bearer '.$token2)
            ->postJson('/api/v1/auth/sessions/terminate-others');

        $res->assertStatus(200)->assertJsonPath('data.terminated_count', 2);

        $this->app->forgetInstance('auth');
        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer '.$token3)
            ->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer '.$token2)
            ->getJson('/api/v1/auth/me')->assertStatus(200);

        $list = $this->withHeader('Authorization', 'Bearer '.$token2)
            ->getJson('/api/v1/auth/sessions')
            ->json('data.sessions');
        $this->assertCount(1, $list);
    }

    // ---------- logout revokes ----------

    public function test_logout_marks_session_revoked_and_deletes_token(): void
    {
        $this->createUser();
        $token = $this->login();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $session = ActiveSession::where('token_hash', hash('sha256', $token))->firstOrFail();
        $this->assertNotNull($session->revoked_at);
        $this->assertNull(PersonalAccessToken::find($session->personal_access_token_id));

        $this->app->forgetInstance('auth');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    // ---------- last-active throttle ----------

    public function test_last_active_updates_at_most_once_per_minute(): void
    {
        $this->createUser();
        $token = $this->login();

        $session = ActiveSession::where('token_hash', hash('sha256', $token))->firstOrFail();

        // Second-precision freeze: MySQL timestamps store no fractional
        // seconds, so a microsecond-bearing $t0 would never equalTo().
        $t0 = Carbon::now()->copy()->startOfSecond();
        Carbon::setTestNow($t0);
        $session->update(['last_active_at' => $t0->copy()->subMinutes(2)]);

        // First hit (2 min stale): updates to t0.
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me')->assertStatus(200);
        $this->assertTrue($session->fresh()->last_active_at->equalTo($t0));

        // Second hit 30s later: no change (inside the 60s window).
        Carbon::setTestNow($t0->copy()->addSeconds(30));
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me')->assertStatus(200);
        $this->assertTrue($session->fresh()->last_active_at->equalTo($t0));

        // Third hit 61s after the update: updates again.
        Carbon::setTestNow($t0->copy()->addSeconds(61));
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me')->assertStatus(200);
        $this->assertTrue($session->fresh()->last_active_at->equalTo($t0->copy()->addSeconds(61)));
    }

    public function test_middleware_never_401s_public_requests(): void
    {
        $this->getJson('/api/v1/catalog/sims')->assertStatus(200);
        $this->getJson('/api/v1/blog')->assertStatus(200);
    }
}
