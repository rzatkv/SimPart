<?php

namespace Tests\Feature\Admin;

use App\Models\BlogPost;
use App\Models\Slide;

/**
 * Admin content: slides + blog CRUD.
 */
class AdminContentTest extends AdminTestCase
{
    // ------------------------------------------------------------------
    // Slides
    // ------------------------------------------------------------------

    public function test_slides_crud(): void
    {
        $this->loginAs('admin');

        $list = $this->getJson('/api/v1/admin/slides');
        $list->assertOk();
        $this->assertGreaterThan(0, $list->json('data.meta.total'));

        $created = $this->postJson('/api/v1/admin/slides', [
            'title' => 'اسلاید تست', 'badge' => 'سیم‌کارت', 'media_type' => 'photo',
            'sort_order' => 99, 'is_active' => true,
        ]);
        $created->assertCreated();
        $slideId = $created->json('data.id');

        $this->getJson('/api/v1/admin/slides/'.$slideId)->assertOk();

        $this->patchJson('/api/v1/admin/slides/'.$slideId, ['title' => 'اسلاید تست ویرایش‌شده'])
            ->assertOk()->assertJsonPath('data.title', 'اسلاید تست ویرایش‌شده');

        $this->deleteJson('/api/v1/admin/slides/'.$slideId)->assertOk();
        $this->assertDatabaseMissing('slides', ['id' => $slideId]);
    }

    public function test_slide_create_requires_title(): void
    {
        $this->loginAs('manager');

        $this->postJson('/api/v1/admin/slides', ['badge' => 'بدون عنوان'])
            ->assertStatus(400);
    }

    // ------------------------------------------------------------------
    // Blog
    // ------------------------------------------------------------------

    public function test_blog_crud(): void
    {
        $this->loginAs('admin');

        $created = $this->postJson('/api/v1/admin/blog', [
            'id' => 'b-test', 'slug' => 'test-article', 'title' => 'مقاله تست',
            'category' => 'آموزش', 'date_fa' => '۱۴۰۵/۰۹/۱۴',
            'excerpt' => 'خلاصه تست', 'body' => ['پاراگراف اول.', 'پاراگراف دوم.'],
            'is_published' => true,
        ]);
        $created->assertCreated();
        $this->assertSame(['پاراگراف اول.', 'پاراگراف دوم.'], $created->json('data.body'));

        $this->getJson('/api/v1/admin/blog/b-test')->assertOk();

        $this->patchJson('/api/v1/admin/blog/b-test', ['is_published' => false])
            ->assertOk()->assertJsonPath('data.is_published', false);

        // Admin list shows unpublished posts too (the public list hides them).
        $list = $this->getJson('/api/v1/admin/blog');
        $this->assertTrue(collect($list->json('data.data'))->contains('id', 'b-test'));

        $this->deleteJson('/api/v1/admin/blog/b-test')->assertOk();
        $this->assertDatabaseMissing('blog_posts', ['id' => 'b-test']);
    }

    public function test_blog_create_rejects_duplicate_slug(): void
    {
        $this->loginAs('admin');
        $existing = BlogPost::query()->first();

        $this->postJson('/api/v1/admin/blog', [
            'id' => 'b-dup', 'slug' => $existing->slug, 'title' => 'تکراری',
            'category' => 'آموزش', 'date_fa' => '۱۴۰۵/۰۹/۱۴', 'body' => ['متن'],
        ])->assertStatus(400);
    }

    public function test_viewer_can_read_content_but_not_write(): void
    {
        $this->loginAs('viewer');
        $slide = Slide::query()->first();

        $this->getJson('/api/v1/admin/slides')->assertOk();
        $this->getJson('/api/v1/admin/slides/'.$slide->id)->assertOk();
        $this->getJson('/api/v1/admin/blog')->assertOk();
        $this->postJson('/api/v1/admin/slides', ['title' => 'نه'])->assertForbidden();
    }
}
