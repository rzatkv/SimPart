<?php

namespace Tests\Feature\Admin;

use App\Models\Phone;
use App\Models\Sim;

/**
 * Admin orders: list / show / status change (admin,manager only).
 * Cancel releases the reserved items (inverse of markSold).
 */
class AdminOrdersTest extends AdminTestCase
{
    public function test_list_is_paginated_and_filterable_by_status_and_search(): void
    {
        $this->loginAs('admin');
        $order = $this->makeOrder();
        $this->makeOrder(['status' => 'ارسال شده']);

        $response = $this->getJson('/api/v1/admin/orders?status=ارسال شده');

        $response->assertOk();
        $this->assertSame(1, $response->json('data.meta.total'));
        $this->assertSame('ارسال شده', $response->json('data.data.0.status'));

        $found = $this->getJson('/api/v1/admin/orders?search='.$order->code);
        $found->assertOk();
        $this->assertSame(1, $found->json('data.meta.total'));
        $this->assertSame($order->code, $found->json('data.data.0.code'));
    }

    public function test_list_rejects_unknown_status(): void
    {
        $this->loginAs('admin');

        $response = $this->getJson('/api/v1/admin/orders?status=نامعتبر');

        $response->assertStatus(400);
        $this->assertSame('VALIDATION_ERROR', $response->json('error.code'));
    }

    public function test_show_includes_items_address_and_delivery_slot(): void
    {
        $this->loginAs('manager');
        $order = $this->makeOrder([], [['kind' => 'phone', 'item_id' => 'a55']]);

        $response = $this->getJson('/api/v1/admin/orders/'.$order->id);

        $response->assertOk();
        $data = $response->json('data');
        $this->assertSame($order->code, $data['code']);
        $this->assertCount(1, $data['items']);
        $this->assertSame('رضا کریمی', $data['address']['recipient_name']);
        $this->assertSame('09123456789', $data['address']['recipient_mobile']);
        $this->assertSame('تهران', $data['address']['province']);
        $this->assertSame('تهران', $data['address']['city']);
        $this->assertSame('خیابان گاندی جنوبی، کوچه ۱۲', $data['address']['address']);
        $this->assertSame('1511111111', $data['address']['postal_code']);
        $this->assertSame('فردا، ساعت ۹ تا ۱۲', $data['delivery_slot']);
        $this->assertSame(1039000, $data['payable']);
    }

    public function test_show_unknown_order_is_404(): void
    {
        $this->loginAs('admin');

        $this->getJson('/api/v1/admin/orders/999999')->assertNotFound();
    }

    public function test_admin_can_change_status_and_manager_too(): void
    {
        $this->loginAs('manager');
        $order = $this->makeOrder();

        $response = $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'در حال آماده‌سازی']);

        $response->assertOk();
        $this->assertSame('در حال آماده‌سازی', $response->json('data.status'));
        $this->assertSame('در حال آماده‌سازی', $order->fresh()->status);
    }

    public function test_status_must_be_one_of_the_five_exact_strings(): void
    {
        $this->loginAs('admin');
        $order = $this->makeOrder();

        $response = $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'تحویل داده شده']);

        $response->assertStatus(400);
        $this->assertSame('VALIDATION_ERROR', $response->json('error.code'));
    }

    public function test_cancel_releases_sim_and_restores_phone_stock(): void
    {
        $this->loginAs('admin');
        $sim = Sim::query()->where('is_available', true)->first();
        $sim->update(['is_available' => false]); // as if sold by the order
        Phone::where('id', 'a55')->update(['stock' => 8]); // 10 - 2 sold
        $order = $this->makeOrder([], [
            ['kind' => 'sim', 'item_id' => (string) $sim->id, 'title' => $sim->number, 'qty' => 1, 'price' => 1000000, 'line_total' => 1000000],
            ['kind' => 'phone', 'item_id' => 'a55', 'title' => 'Galaxy A55 5G', 'qty' => 2, 'price' => 1000000, 'line_total' => 2000000],
        ]);

        $response = $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'لغو شده']);

        $response->assertOk();
        $this->assertTrue($sim->fresh()->is_available);
        $this->assertSame(10, Phone::find('a55')->stock);

        // A second cancel must not release twice.
        $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'لغو شده'])->assertOk();
        $this->assertSame(10, Phone::find('a55')->stock);
    }

    public function test_viewer_can_list_and_show_but_not_change_status(): void
    {
        $this->loginAs('viewer');
        $order = $this->makeOrder();

        $this->getJson('/api/v1/admin/orders')->assertOk();
        $this->getJson('/api/v1/admin/orders/'.$order->id)->assertOk();
        $this->patchJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'ارسال شده'])
            ->assertForbidden();
    }
}
