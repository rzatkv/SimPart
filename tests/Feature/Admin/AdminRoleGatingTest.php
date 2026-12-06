<?php

namespace Tests\Feature\Admin;

/**
 * Role gating for the admin API (the brief's four named cases + the
 * neighbouring gates). These assert BE-AUTH's middleware contract:
 * - unauthenticated → 401 {ok:false, error:{code:UNAUTHENTICATED}}
 * - authenticated but wrong role → 403
 */
class AdminRoleGatingTest extends AdminTestCase
{
    public function test_unauthenticated_dashboard_is_401(): void
    {
        $response = $this->getJson('/api/v1/admin/dashboard');

        $response->assertStatus(401);
        $this->assertFalse($response->json('ok'));
        $this->assertSame('UNAUTHENTICATED', $response->json('error.code'));
    }

    public function test_unauthenticated_orders_list_is_401(): void
    {
        $this->getJson('/api/v1/admin/orders')->assertStatus(401);
    }

    public function test_viewer_post_to_catalog_is_403(): void
    {
        $this->loginAs('viewer');

        $this->postJson('/api/v1/admin/sims', [
            'operator_id' => 1, 'number' => '09129998888', 'type' => 'permanent', 'price' => 1000,
        ])->assertForbidden();

        $this->postJson('/api/v1/admin/phones', [
            'id' => 'nope', 'brand' => 'x', 'model' => 'y', 'price' => 1,
        ])->assertForbidden();
    }

    public function test_support_patch_order_status_is_403(): void
    {
        $this->loginAs('support');
        $order = $this->makeOrder();

        $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'ارسال شده'])
            ->assertForbidden();
        $this->assertSame('ثبت شده', $order->fresh()->status);
    }

    public function test_viewer_reply_to_ticket_is_403(): void
    {
        $this->loginAs('viewer');
        $ticket = $this->makeTicket();

        $this->postJson('/api/v1/admin/tickets/'.$ticket->id.'/reply', ['text' => 'سلام'])
            ->assertForbidden();
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_support_cannot_read_wallet_but_viewer_can(): void
    {
        $this->loginAs('support');
        $this->getJson('/api/v1/admin/wallet/transactions')->assertForbidden();
        $this->getJson('/api/v1/admin/wallet/summary')->assertForbidden();

        $this->loginAs('viewer');
        $this->getJson('/api/v1/admin/wallet/transactions')->assertOk();
        $this->getJson('/api/v1/admin/wallet/summary')->assertOk();
    }

    public function test_manager_cannot_toggle_user_active_or_write_settings(): void
    {
        $this->loginAs('manager');
        $user = \App\Models\User::factory()->create();

        $this->patchJson('/api/v1/admin/users/'.$user->id.'/toggle-active')->assertForbidden();
        $this->patchJson('/api/v1/admin/settings', ['shipping_fee' => 1])->assertForbidden();
    }

    public function test_viewer_cannot_read_settings(): void
    {
        $this->loginAs('viewer');

        $this->getJson('/api/v1/admin/settings')->assertForbidden();
    }

    public function test_support_can_reply_and_close_tickets(): void
    {
        $this->loginAs('support');
        $ticket = $this->makeTicket();

        $this->postJson('/api/v1/admin/tickets/'.$ticket->id.'/reply', ['text' => 'پاسخ پشتیبانی'])
            ->assertCreated();
        $this->patchJson('/api/v1/admin/tickets/'.$ticket->id.'/close')->assertOk();
    }
}
