<?php

namespace Tests\Feature\Admin;

use App\Models\AccessoryCategory;
use App\Models\Category;

/**
 * Admin category expansion: shop chips + accessory groups via ?kind=,
 * visibility flag, and product assignment.
 * Runs at integration, after the coordinator wires
 * routes/api/admin-expansion.php into routes/api.php.
 */
class CategoryExpansionTest extends AdminTestCase
{
    public function test_admin_can_create_shop_category_and_toggle_visibility(): void
    {
        $this->loginAs('admin');

        $response = $this->postJson('/api/v1/admin/categories', [
            'key' => 'vip-sims',
            'label' => 'سیم‌کارت‌های ویژه',
            'sort_order' => 5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.key', 'vip-sims')
            ->assertJsonPath('data.is_visible', true)
            ->assertJsonPath('data.kind', 'shop');

        $id = $response->json('data.id');

        $this->patchJson("/api/v1/admin/categories/{$id}", ['is_visible' => false])
            ->assertOk()
            ->assertJsonPath('data.is_visible', false);

        $this->assertDatabaseHas('categories', ['key' => 'vip-sims', 'is_visible' => false]);
    }

    public function test_kind_param_selects_the_accessory_categories_table(): void
    {
        $this->loginAs('manager');

        $response = $this->postJson('/api/v1/admin/categories?kind=accessory', [
            'key' => 'watch',
            'label' => 'ساعت هوشمند',
        ]);

        $response->assertCreated()->assertJsonPath('data.kind', 'accessory');
        $this->assertDatabaseHas('accessory_categories', ['key' => 'watch']);
        $this->assertDatabaseMissing('categories', ['key' => 'watch']);

        $list = $this->getJson('/api/v1/admin/categories?kind=accessory')->assertOk();
        $keys = collect($list->json('data.data'))->pluck('key')->all();
        $this->assertContains('watch', $keys);

        $shopList = $this->getJson('/api/v1/admin/categories')->assertOk();
        $this->assertNotContains('watch', collect($shopList->json('data.data'))->pluck('key')->all());
    }

    public function test_assign_accessory_to_accessory_category_sets_its_category_id(): void
    {
        $this->loginAs('admin');

        $category = AccessoryCategory::query()->where('key', 'case')->firstOrFail();

        $response = $this->postJson(
            "/api/v1/admin/categories/{$category->id}/assign?kind=accessory",
            ['kind' => 'accessory', 'product_id' => 'acc1']
        );

        $response->assertOk()->assertJsonPath('data.product.category_id', $category->id);
        $this->assertDatabaseHas('accessories', ['id' => 'acc1', 'category_id' => $category->id]);
    }

    public function test_assign_product_to_shop_category_creates_a_pivot_row(): void
    {
        $this->loginAs('admin');

        $category = Category::create(['key' => 'featured', 'label' => 'ویژه', 'sort_order' => 1]);

        $response = $this->postJson(
            "/api/v1/admin/categories/{$category->id}/assign",
            ['kind' => 'phone', 'product_id' => 'a55']
        );

        $response->assertCreated()->assertJsonPath('data.product.item_id', 'a55');
        $this->assertDatabaseHas('category_product', [
            'category_id' => $category->id,
            'kind' => 'phone',
            'product_id' => 'a55',
        ]);
    }

    public function test_assign_unknown_product_returns_404_and_all_category_cannot_be_deleted(): void
    {
        $this->loginAs('admin');

        $category = Category::create(['key' => 'featured2', 'label' => 'ویژه ۲', 'sort_order' => 1]);

        $this->postJson(
            "/api/v1/admin/categories/{$category->id}/assign",
            ['kind' => 'phone', 'product_id' => 'no-such-phone']
        )->assertNotFound();

        $all = Category::query()->where('key', 'all')->firstOrFail();

        $this->deleteJson("/api/v1/admin/categories/{$all->id}")
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }
}
