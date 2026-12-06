<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Accessory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Phone;
use App\Models\Sim;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GET /api/v1/admin/dashboard — stats, recent orders, low stock,
 * sales by operator, orders by status. All authenticated admin roles.
 *
 * Revenue counts non-cancelled orders only (a cancelled order is not
 * revenue); order counts include every order.
 */
class DashboardController extends AdminBaseController
{
    public function index(Request $request): JsonResponse
    {
        $today = Carbon::today('Asia/Tehran');
        $monthStart = Carbon::now('Asia/Tehran')->startOfMonth();

        $paid = Order::query()->where('status', '!=', 'لغو شده');

        $revenueToday = (clone $paid)->where('created_at', '>=', $today)->sum('payable');
        $revenueMonth = (clone $paid)->where('created_at', '>=', $monthStart)->sum('payable');
        $ordersToday = Order::query()->where('created_at', '>=', $today)->count();
        $ordersTotal = Order::query()->count();
        $usersCount = User::query()->count();
        // "Open" = anything not closed (open + answered both still need work).
        $openTickets = Ticket::query()->where('status', '!=', Ticket::STATUS_CLOSED)->count();

        $recentOrders = Order::query()->withCount('items')->latest()->take(5)->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'code' => $order->code,
                'status' => $order->status,
                'customer_name' => $order->customer_name,
                'customer_mobile' => $order->customer_mobile,
                'items_count' => $order->items_count,
                'payable' => (int) $order->payable,
                'created_at' => $order->created_at?->toIso8601String(),
            ])->all();

        // Low stock: phones + accessories with stock < 5 (SCHEMA.md: `stock`
        // INT UNSIGNED on phones/accessories/sim_packs; SIMs are unique
        // numbers tracked by is_available, not stock).
        $lowStockPhones = Phone::query()->where('stock', '<', 5)->orderBy('stock')->take(10)->get()
            ->map(fn (Phone $phone) => [
                'kind' => 'phone',
                'id' => $phone->id,
                'title' => $phone->brand.' '.$phone->model,
                'stock' => (int) $phone->stock,
                'is_available' => (bool) $phone->is_available,
            ])->all();

        $lowStockAccessories = Accessory::query()->where('stock', '<', 5)->orderBy('stock')->take(10)->get()
            ->map(fn (Accessory $accessory) => [
                'kind' => 'accessory',
                'id' => $accessory->id,
                'title' => $accessory->name,
                'stock' => (int) $accessory->stock,
                'is_available' => (bool) $accessory->is_available,
            ])->all();

        $simsAvailability = [
            'available' => Sim::query()->where('is_available', true)->count(),
            'sold' => Sim::query()->where('is_available', false)->count(),
            'total' => Sim::query()->count(),
        ];

        // Sales by operator: SIM order lines joined to their SIM + operator.
        // Cancelled orders are excluded (their SIMs are released again).
        $salesByOperator = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('sims', 'sims.id', '=', 'order_items.item_id')
            ->join('operators', 'operators.id', '=', 'sims.operator_id')
            ->where('order_items.kind', 'sim')
            ->where('orders.status', '!=', 'لغو شده')
            ->groupBy('operators.id', 'operators.key', 'operators.name')
            ->select([
                'operators.key as operator',
                'operators.name as operator_name',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(order_items.line_total) as revenue'),
            ])
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'operator' => $row->operator,
                'operator_name' => $row->operator_name,
                'orders_count' => (int) $row->orders_count,
                'revenue' => (int) $row->revenue,
            ])->all();

        // Orders by status — every known status present, even at zero.
        $byStatus = Order::query()
            ->groupBy('status')
            ->select(['status', DB::raw('COUNT(*) as count')])
            ->pluck('count', 'status')
            ->all();

        $ordersByStatus = [];
        foreach (self::ORDER_STATUSES as $status) {
            $ordersByStatus[] = ['status' => $status, 'count' => (int) ($byStatus[$status] ?? 0)];
        }

        return $this->ok([
            'stats' => [
                'revenue_today' => (int) $revenueToday,
                'revenue_month' => (int) $revenueMonth,
                'orders_today' => (int) $ordersToday,
                'orders_total' => (int) $ordersTotal,
                'users_count' => (int) $usersCount,
                'open_tickets' => (int) $openTickets,
            ],
            'recent_orders' => $recentOrders,
            'low_stock' => [
                'phones' => $lowStockPhones,
                'accessories' => $lowStockAccessories,
            ],
            'sims_availability' => $simsAvailability,
            'sales_by_operator' => $salesByOperator,
            'orders_by_status' => $ordersByStatus,
        ]);
    }
}
