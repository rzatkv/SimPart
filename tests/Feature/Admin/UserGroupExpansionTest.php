<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\UserGroup;
use App\Services\OrderPricing;

/**
 * Admin user-group expansion: CRUD, bulk + single assignment, members
 * list, delete-moves-members-to-default, and the group discount in
 * OrderPricing.
 * Runs at integration, after the coordinator wires
 * routes/api/admin-expansion.php into routes/api.php.
 */
class UserGroupExpansionTest extends AdminTestCase
{
    public function test_admin_can_create_group_and_discount_percent_is_capped(): void
    {
        $this->loginAs('admin');

        $response = $this->postJson('/api/v1/admin/user-groups', [
            'name' => 'مشتریان ویژه',
            'badge' => 'VIP',
            'color' => '#eab308',
            'discount_percent' => 15,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'مشتریان ویژه')
            ->assertJsonPath('data.discount_percent', 15);

        $this->postJson('/api/v1/admin/user-groups', [
            'name' => 'گروه بد',
            'discount_percent' => 101,
        ])->assertStatus(400);
    }

    public function test_bulk_assign_and_single_assign_and_members_list(): void
    {
        $this->loginAs('manager');

        $group = UserGroup::create(['name' => 'طلایی', 'discount_percent' => 10]);
        $users = User::factory()->count(2)->create();

        $response = $this->postJson("/api/v1/admin/user-groups/{$group->id}/assign", [
            'user_ids' => $users->pluck('id')->all(),
        ]);

        $response->assertOk()->assertJsonPath('data.assigned_count', 2);
        $this->assertDatabaseHas('users', ['id' => $users[0]->id, 'group_id' => $group->id]);

        $members = $this->getJson("/api/v1/admin/user-groups/{$group->id}/members")->assertOk();
        $this->assertSame(2, $members->json('data.meta.total'));

        $other = User::factory()->create();
        $this->postJson("/api/v1/admin/users/{$other->id}/assign-group", [
            'group_id' => $group->id,
        ])->assertOk()->assertJsonPath('data.user.group_id', $group->id);
    }

    public function test_deleting_a_group_moves_members_to_the_default_group(): void
    {
        $this->loginAs('admin');

        $group = UserGroup::create(['name' => 'موقت', 'discount_percent' => 5]);
        $user = User::factory()->create();
        $user->forceFill(['group_id' => $group->id])->save();

        $this->deleteJson("/api/v1/admin/user-groups/{$group->id}")
            ->assertOk()
            ->assertJsonPath('data.message', 'گروه حذف شد؛ اعضا به گروه پیش‌فرض منتقل شدند.');

        $default = UserGroup::query()->where('is_default', true)->firstOrFail();
        $this->assertSame('مشتریان عادی', $default->name);
        $this->assertSame($default->id, $user->fresh()->group_id);
    }

    public function test_default_group_cannot_be_deleted(): void
    {
        $this->loginAs('admin');

        $default = UserGroup::defaultGroup();

        $this->deleteJson("/api/v1/admin/user-groups/{$default->id}")
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_group_discount_applies_after_promo_in_order_pricing(): void
    {
        $group = UserGroup::create(['name' => 'طلایی', 'discount_percent' => 10]);
        $user = User::factory()->create();
        $user->forceFill(['group_id' => $group->id])->save();

        // Phone a55: 21,500,000 تومان, no item discount. 10% group
        // discount = 2,150,000; free shipping (above 1,000,000).
        $priced = OrderPricing::priceItems(
            [['kind' => 'phone', 'id' => 'a55', 'qty' => 1]],
            null,
            400,
            false,
            $user->fresh()
        );

        $this->assertSame(2150000, $priced['group_discount']);
        $this->assertSame('طلایی', $priced['group']['name']);
        $this->assertSame(19350000, $priced['payable']);

        // Guest (no user): no group discount at all.
        $guest = OrderPricing::priceItems(
            [['kind' => 'phone', 'id' => 'a55', 'qty' => 1]],
            null,
            400
        );

        $this->assertSame(0, $guest['group_discount']);
        $this->assertNull($guest['group']);
        $this->assertSame(21500000, $guest['payable']);
    }
}
