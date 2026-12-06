<?php

namespace Tests\Feature\Admin;

use App\Models\User;

/**
 * Admin users: list / show / toggle-active (admin only).
 */
class AdminUsersTest extends AdminTestCase
{
    public function test_list_is_paginated_and_searchable(): void
    {
        $this->loginAs('admin');
        User::factory()->create(['name' => 'علی رضایی', 'mobile' => '09111111111']);

        $response = $this->getJson('/api/v1/admin/users?search=علی');

        $response->assertOk();
        $this->assertSame(1, $response->json('data.meta.total'));
        $this->assertSame('09111111111', $response->json('data.data.0.mobile'));
        $this->assertTrue($response->json('data.data.0.is_active'));
    }

    public function test_show_includes_orders_count(): void
    {
        $this->loginAs('support');
        $user = User::factory()->create();
        $this->makeOrder(['user_id' => $user->id]);
        $this->makeOrder(['user_id' => $user->id]);

        $response = $this->getJson('/api/v1/admin/users/'.$user->id);

        $response->assertOk();
        $this->assertSame(2, $response->json('data.orders_count'));
        $this->assertSame($user->mobile, $response->json('data.mobile'));
    }

    public function test_admin_can_toggle_active_back_and_forth(): void
    {
        $this->loginAs('admin');
        $user = User::factory()->create();

        $off = $this->patchJson('/api/v1/admin/users/'.$user->id.'/toggle-active');
        $off->assertOk();
        $this->assertFalse($off->json('data.is_active'));

        $on = $this->patchJson('/api/v1/admin/users/'.$user->id.'/toggle-active');
        $on->assertOk();
        $this->assertTrue($on->json('data.is_active'));
    }

    public function test_viewer_can_read_users(): void
    {
        $this->loginAs('viewer');
        $user = User::factory()->create();

        $this->getJson('/api/v1/admin/users')->assertOk();
        $this->getJson('/api/v1/admin/users/'.$user->id)->assertOk();
    }
}
