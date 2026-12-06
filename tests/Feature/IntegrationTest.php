<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Coordinator integration tests: the seams between the four feature
 * agents — fresh migrate + seed, the users-location FKs, the spec error
 * envelopes for middleware-raised failures, the address recipient
 * fields, and the route groups.
 */
class IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase migrates fresh once per process; other test
        // classes do not seed, so seed here when the tables are empty.
        if (DB::table('operators')->count() === 0) {
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }
    }

    public function test_seed_counts_match_the_frontend_source(): void
    {
        $this->assertSame(7, DB::table('operators')->count());
        $this->assertSame(34, DB::table('prefixes')->count());
        $this->assertSame(10, DB::table('categories')->count());
        $this->assertSame(40, DB::table('sims')->count());
        $this->assertSame(8, DB::table('phones')->count());
        $this->assertSame(12, DB::table('accessories')->count());
        $this->assertSame(10, DB::table('provinces')->count());
        $this->assertSame(39, DB::table('cities')->count());
        $this->assertSame(6, DB::table('blog_posts')->count());
        $this->assertSame(4, DB::table('ticket_departments')->count());
        $this->assertSame(2, DB::table('promo_codes')->count());
    }

    public function test_users_location_foreign_keys_exist(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'province_id'));
        $this->assertTrue(Schema::hasColumn('users', 'city_id'));

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('users')->insert([
            'name' => 'FK probe',
            'mobile' => '09120000001',
            'password' => 'x',
            'province_id' => 999999,
            'city_id' => 999999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_track_throttle_returns_spec_429_envelope(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->getJson('/api/v1/orders/SP-000000');
        }

        $response = $this->getJson('/api/v1/orders/SP-000000');

        $response->assertStatus(429);
        $response->assertJsonPath('ok', false);
        $response->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    public function test_addresses_accept_recipient_fields(): void
    {
        $user = User::factory()->create();
        $city = DB::table('cities')->first();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/addresses', [
            'label' => 'خانه',
            'recipient_name' => 'رضا کریمی',
            'recipient_mobile' => '09123456789',
            'province_id' => $city->province_id,
            'city_id' => $city->id,
            'address' => 'تهران، خیابان ولیعصر، پلاک ۱۲',
            'postal_code' => '1234567890',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.recipient_name', 'رضا کریمی');
        $response->assertJsonPath('data.recipient_mobile', '09123456789');
        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'recipient_name' => 'رضا کریمی',
            'recipient_mobile' => '09123456789',
        ]);
    }

    public function test_api_route_groups_are_registered(): void
    {
        $uris = collect(Route::getRoutes())->map->uri()->all();

        foreach ([
            'api/v1/auth/register',
            'api/v1/catalog/sims',
            'api/v1/orders',
            'api/v1/addresses',
            'api/v1/favorites',
            'api/v1/wallet',
            'api/v1/tickets',
            'api/v1/blog',
            'api/v1/pricing/factors',
            'api/v1/detector/detect',
            'api/v1/settings',
        ] as $uri) {
            $this->assertContains($uri, $uris, "missing route $uri");
        }
    }
}
