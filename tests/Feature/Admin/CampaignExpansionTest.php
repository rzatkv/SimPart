<?php

namespace Tests\Feature\Admin;

use App\Models\Campaign;

/**
 * Admin campaign expansion: CRUD + publish/unpublish + active list.
 * Runs at integration, after the coordinator wires
 * routes/api/admin-expansion.php into routes/api.php.
 */
class CampaignExpansionTest extends AdminTestCase
{
    public function test_admin_can_create_and_publish_campaign(): void
    {
        $this->loginAs('admin');

        $response = $this->postJson('/api/v1/admin/campaigns', [
            'title' => 'جشنواره زمستان',
            'slug' => 'winter-festival',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'applies_to' => 'store',
            'status' => 'draft',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'winter-festival')
            ->assertJsonPath('data.status', 'draft');

        $id = $response->json('data.id');

        $this->postJson("/api/v1/admin/campaigns/{$id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.is_active', true);

        $this->postJson("/api/v1/admin/campaigns/{$id}/unpublish")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');
    }

    public function test_campaign_slug_must_be_unique_and_percent_capped_at_100(): void
    {
        $this->loginAs('manager');

        $payload = [
            'title' => 'کمپین اول',
            'slug' => 'first-campaign',
            'discount_type' => 'percent',
            'discount_value' => 20,
        ];

        $this->postJson('/api/v1/admin/campaigns', $payload)->assertCreated();

        $this->postJson('/api/v1/admin/campaigns', $payload)
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->postJson('/api/v1/admin/campaigns', array_merge($payload, [
            'slug' => 'second-campaign',
            'discount_value' => 101,
        ]))->assertStatus(400);
    }

    public function test_active_lists_only_published_campaigns_inside_their_window(): void
    {
        $this->loginAs('admin');

        Campaign::create([
            'title' => 'فعال',
            'slug' => 'active-one',
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'status' => 'published',
        ]);

        Campaign::create([
            'title' => 'پیش‌نویس',
            'slug' => 'draft-one',
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'status' => 'draft',
        ]);

        Campaign::create([
            'title' => 'منقضی',
            'slug' => 'expired-one',
            'discount_type' => 'fixed',
            'discount_value' => 50000,
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->subDay(),
            'status' => 'published',
        ]);

        $response = $this->getJson('/api/v1/admin/campaigns/active');

        $response->assertOk();
        $slugs = collect($response->json('data.data'))->pluck('slug')->all();
        $this->assertSame(['active-one'], $slugs);
    }

    public function test_viewer_cannot_write_campaigns(): void
    {
        $this->loginAs('viewer');

        $this->postJson('/api/v1/admin/campaigns', [
            'title' => 'کمپین',
            'slug' => 'nope',
            'discount_type' => 'percent',
            'discount_value' => 5,
        ])->assertForbidden();

        $this->getJson('/api/v1/admin/campaigns')->assertOk();
    }

    public function test_guests_get_401_on_admin_campaigns(): void
    {
        $this->getJson('/api/v1/admin/campaigns')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
