<?php

namespace Tests\Feature\Admin;

use App\Models\Accessory;
use App\Models\OrderItem;
use App\Models\Phone;
use App\Models\Sim;

/**
 * GET /api/v1/admin/dashboard — stats, recent orders, low stock,
 * SIM availability, sales by operator, orders by status.
 */
class AdminDashboardTest extends AdminTestCase
{
    public function test_dashboard_returns_all_sections_for_admin(): void
    {
        $this->loginAs('admin');
        $this->makeOrder();

        $response = $this->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $response->assertJsonStructure([
            'ok',
            'data' => [
                'stats' => ['revenue_today', 'revenue_month', 'orders_today', 'orders_total', 'users_count', 'open_tickets'],
                'recent_orders',
                'low_stock' => ['phones', 'accessories'],
                'sims_availability' => ['available', 'sold', 'total'],
                'sales_by_operator',
                'orders_by_status',
            ],
        ]);
        $this->assertTrue($response->json('ok'));
        $this->assertSame(1, $response->json('data.stats.orders_total'));
        $this->assertSame(5, count($response->json('data.orders_by_status')));
    }

    public function test_revenue_excludes_cancelled_orders(): void
    {
        $this->loginAs('admin');
        $this->makeOrder(['status' => 'ثبت شده', 'payable' => 1000000]);
        $this->makeOrder(['status' => 'لغو شده', 'payable' => 5000000]);

        $response = $this->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $this->assertSame(1000000, $response->json('data.stats.revenue_today'));
        $this->assertSame(2, $response->json('data.stats.orders_total'));
        $byStatus = collect($response->json('data.orders_by_status'))->keyBy('status');
        $this->assertSame(1, $byStatus['لغو شده']['count']);
    }

    public function test_low_stock_lists_phones_and_accessories_under_five(): void
    {
        $this->loginAs('admin');
        Phone::where('id', 'a55')->update(['stock' => 2]);

        $response = $this->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $phones = collect($response->json('data.low_stock.phones'));
        $this->assertTrue($phones->contains('id', 'a55'));
        $this->assertSame(2, $phones->firstWhere('id', 'a55')['stock']);
    }

    public function test_sales_by_operator_sums_sim_lines(): void
    {
        $this->loginAs('admin');
        $sim = Sim::query()->where('is_available', true)->first();
        $this->assertNotNull($sim);
        $this->makeOrder([], [[
            'kind' => 'sim',
            'item_id' => (string) $sim->id,
            'title' => $sim->number,
            'qty' => 1,
            'price' => 2000000,
            'line_total' => 2000000,
        ]]);
        // A cancelled order's SIM lines must not count as sales.
        $cancelled = $this->makeOrder(['status' => 'لغو شده']);
        OrderItem::create([
            'order_id' => $cancelled->id,
            'kind' => 'sim',
            'item_id' => (string) $sim->id,
            'title' => $sim->number,
            'qty' => 1,
            'price' => 9000000,
            'discount_pct' => 0,
            'line_total' => 9000000,
        ]);

        $response = $this->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $sales = collect($response->json('data.sales_by_operator'));
        $this->assertSame(1, $sales->count());
        $this->assertSame(2000000, $sales->first()['revenue']);
        $this->assertSame(1, $sales->first()['orders_count']);
    }

    public function test_viewer_can_read_dashboard(): void
    {
        $this->loginAs('viewer');

        $this->getJson('/api/v1/admin/dashboard')->assertOk();
    }

    public function test_open_tickets_counts_non_closed(): void
    {
        $this->loginAs('admin');
        $this->makeTicket();
        $this->makeTicket(['status' => 'closed']);

        $response = $this->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $this->assertSame(1, $response->json('data.stats.open_tickets'));
        // Each ticket belongs to its own user (makeTicket creates one).
        $this->assertSame(2, $response->json('data.stats.users_count'));
    }
}
