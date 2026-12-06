<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\UpdateOrderStatusRequest;
use App\Models\Accessory;
use App\Models\Domain;
use App\Models\Landline;
use App\Models\Order;
use App\Models\Phone;
use App\Models\Sim;
use App\Models\SimPack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin orders: list / show / status change.
 *
 * NOTE: the user-side OrderController has NO cancel logic (there was no
 * admin side in v1) — so the release-on-cancel below is new here, written
 * as the exact inverse of OrderController::markSold(): unique numbers
 * (SIM/landline/domain) become available again, stock-counted kinds
 * (phone/accessory/pack) get their qty back. It only runs when the order
 * was not already cancelled, so a repeated cancel cannot double-release.
 */
class OrderController extends AdminBaseController
{
    // ------------------------------------------------------------------
    // GET /orders (+?status&search)
    // ------------------------------------------------------------------

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        if (is_string($status) && $status !== '' && ! in_array($status, self::ORDER_STATUSES, true)) {
            return $this->fail('VALIDATION_ERROR', 'وضعیت سفارش معتبر نیست.', 400, [
                'status' => ['وضعیت سفارش معتبر نیست.'],
            ]);
        }

        $query = Order::query()->withCount('items')->latest();

        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('code', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_mobile', 'like', '%'.$search.'%');
            });
        }

        $orders = $query->paginate($this->perPage($request));
        $items = $orders->getCollection()->map(fn (Order $order) => $this->summary($order))->all();

        return $this->ok($this->paginatorArray($orders, $items));
    }

    // ------------------------------------------------------------------
    // GET /orders/{order} — full detail, incl. every address field the
    // postal label needs (recipient, province, city, street, postal code).
    // ------------------------------------------------------------------

    public function show(Order $order): JsonResponse
    {
        return $this->ok($this->resource($order));
    }

    // ------------------------------------------------------------------
    // PATCH /orders/{order}/status — admin,manager only (route).
    // ------------------------------------------------------------------

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $status = $request->validated()['status'];
        $wasCancelled = $order->status === 'لغو شده';

        DB::transaction(function () use ($order, $status, $wasCancelled) {
            $order->update(['status' => $status]);

            if ($status === 'لغو شده' && ! $wasCancelled) {
                $this->releaseReservedItems($order);
            }
        });

        return $this->ok($this->resource($order->fresh()));
    }

    /** Inverse of the user OrderController::markSold(). */
    private function releaseReservedItems(Order $order): void
    {
        foreach ($order->items as $item) {
            match ($item->kind) {
                'sim' => Sim::where('id', $item->item_id)->update(['is_available' => true]),
                'landline' => Landline::where('id', $item->item_id)->update(['is_available' => true]),
                'domain' => Domain::where('id', $item->item_id)->update(['is_available' => true]),
                'phone' => Phone::where('id', $item->item_id)->increment('stock', $item->qty),
                'accessory' => Accessory::where('id', $item->item_id)->increment('stock', $item->qty),
                'pack' => SimPack::where('id', $item->item_id)->increment('stock', $item->qty),
            };
        }
    }

    private function summary(Order $order): array
    {
        return [
            'id' => $order->id,
            'code' => $order->code,
            'status' => $order->status,
            'customer_name' => $order->customer_name,
            'customer_mobile' => $order->customer_mobile,
            'items_count' => $order->items_count ?? $order->items()->count(),
            'payable' => (int) $order->payable,
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    private function resource(Order $order): array
    {
        $order->loadMissing(['items', 'user']);

        return [
            'id' => $order->id,
            'code' => $order->code,
            'status' => $order->status,
            'user_id' => $order->user_id,
            'user' => $order->user ? [
                'id' => $order->user->id,
                'name' => $order->user->name,
                'mobile' => $order->user->mobile,
            ] : null,
            'items' => $order->items->map(fn ($item) => [
                'kind' => $item->kind,
                'item_id' => $item->kind === 'sim' ? (int) $item->item_id : $item->item_id,
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'qty' => (int) $item->qty,
                'price' => (int) $item->price,
                'discount_pct' => (int) $item->discount_pct,
                'line_total' => (int) $item->line_total,
            ])->all(),
            'subtotal' => (int) $order->subtotal,
            'items_discount' => (int) $order->items_discount,
            'promo_code' => $order->promo_code,
            'promo_discount' => (int) $order->promo_discount,
            'discount' => (int) $order->discountTotal(),
            'shipping' => (int) $order->shipping,
            'payable' => (int) $order->payable,
            'customer' => [
                'name' => $order->customer_name,
                'mobile' => $order->customer_mobile,
                'province' => $order->province,
                'city' => $order->city,
                'address' => $order->address,
                'postal_code' => $order->postal_code,
            ],
            // Same fields, grouped for the printable postal label.
            'address' => [
                'recipient_name' => $order->customer_name,
                'recipient_mobile' => $order->customer_mobile,
                'province' => $order->province,
                'city' => $order->city,
                'address' => $order->address,
                'postal_code' => $order->postal_code,
            ],
            'delivery_slot' => $order->delivery_slot,
            'date_fa' => $this->jalaliDate($order->created_at),
            'date_iso' => $order->created_at?->copy()->setTimezone('Asia/Tehran')->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }
}
