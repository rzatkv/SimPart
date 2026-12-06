<?php

namespace Tests\Feature\Admin;

use App\Models\LandingPage;

/**
 * Admin landing-page expansion: CRUD + publish/unpublish + block
 * allowlist validation.
 * Runs at integration, after the coordinator wires
 * routes/api/admin-expansion.php into routes/api.php.
 */
class LandingPageExpansionTest extends AdminTestCase
{
    public function test_admin_can_create_page_with_valid_blocks_and_publish_it(): void
    {
        $this->loginAs('admin');

        $response = $this->postJson('/api/v1/admin/pages', [
            'slug' => 'winter-sale',
            'title' => 'فروش زمستانه',
            'blocks' => [
                ['type' => 'hero', 'props' => ['title' => 'فروش ویژه']],
                ['type' => 'sim-showcase', 'props' => ['count' => 8]],
                ['type' => 'countdown', 'props' => ['ends_at' => '2026-12-31']],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'winter-sale')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.blocks.0.type', 'hero');

        $id = $response->json('data.id');

        $this->postJson("/api/v1/admin/pages/{$id}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $this->postJson("/api/v1/admin/pages/{$id}/unpublish")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');
    }

    public function test_invalid_block_type_is_rejected_and_slug_must_be_unique(): void
    {
        $this->loginAs('manager');

        $this->postJson('/api/v1/admin/pages', [
            'slug' => 'bad-blocks',
            'title' => 'صفحه بد',
            'blocks' => [
                ['type' => 'script', 'props' => []],
            ],
        ])->assertStatus(400);

        $payload = ['slug' => 'dup-page', 'title' => 'صفحه یک', 'blocks' => []];
        $this->postJson('/api/v1/admin/pages', $payload)->assertCreated();
        $this->postJson('/api/v1/admin/pages', $payload)->assertStatus(400);

        $page = LandingPage::query()->where('slug', 'dup-page')->firstOrFail();

        $this->patchJson("/api/v1/admin/pages/{$page->id}", [
            'blocks' => [
                ['type' => 'text', 'props' => ['body' => 'سلام']],
                ['type' => 'video', 'props' => ['src' => '/storage/slides/promo.mp4']],
            ],
        ])->assertOk()->assertJsonPath('data.blocks.1.type', 'video');

        $this->deleteJson("/api/v1/admin/pages/{$page->id}")
            ->assertOk()
            ->assertJsonPath('data.message', 'صفحه حذف شد.');
        $this->assertDatabaseMissing('landing_pages', ['slug' => 'dup-page']);
    }

    public function test_viewer_cannot_write_pages(): void
    {
        $this->loginAs('viewer');

        $this->postJson('/api/v1/admin/pages', [
            'slug' => 'viewer-page',
            'title' => 'صفحه',
        ])->assertForbidden();

        $this->getJson('/api/v1/admin/pages')->assertOk();
    }
}
