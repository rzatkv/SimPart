<?php

namespace App\Services;

use App\Models\Accessory;
use App\Models\Domain;
use App\Models\Landline;
use App\Models\Phone;
use App\Models\PromoCode;
use App\Models\Setting;
use App\Models\Sim;
use App\Models\SimPack;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Order money math — the server-side mirror of the frontend cart.js.
 *
 * Rules (API_SPEC.md §3, must match cart.js exactly):
 * - line_original = round(price / (1 - discountPct/100)) when pct > 0, else price.
 * - items_discount = Σ (line_original − price) × qty.
 * - promo_discount = round((subtotal − items_discount) × promo_pct / 100)
 *   (promo applies AFTER item discounts).
 * - group_discount = round((subtotal − items_discount − promo_discount)
 *   × group_pct / 100) — the ordering user's group discount
 *   (users.group_id → user_groups.discount_percent, 0–100), applied
 *   AFTER the promo discount. Guests (no user) get 0.
 * - shipping = 0 if the cart is empty; 0 if subtotal − total_discount ≥
 *   1,000,000; else 39,000.
 * - payable = subtotal − total_discount + shipping.
 *
 * All money is integer تومان — no floats anywhere. Client-supplied prices
 * are IGNORED: everything is re-priced from the DB.
 */
class OrderPricing
{
    /** Fallbacks from SEED_DATA.json — the settings table wins when seeded. */
    public const SHIPPING_FEE = 39000;

    public const FREE_SHIPPING_MIN = 1000000;

    public const CURRENCY = 'تومان';

    public const KINDS = ['sim', 'phone', 'accessory', 'landline', 'domain', 'pack'];

    /** Kinds that are unique — exactly 1 per order (frontend canStep() rule). */
    public const UNIQUE_KINDS = ['sim', 'landline', 'domain', 'pack'];

    /** Kinds counted by stock instead of a single availability flag. */
    public const STOCK_KINDS = ['phone', 'accessory', 'pack'];

    private static ?int $shippingFee = null;

    private static ?int $freeShippingMin = null;

    // ------------------------------------------------------------------
    // Settings (shipping fee / free-shipping threshold)
    // ------------------------------------------------------------------

    public static function shippingFee(): int
    {
        if (self::$shippingFee === null) {
            $value = Setting::value('shipping_fee');
            self::$shippingFee = $value !== null && is_numeric($value)
                ? (int) $value
                : self::SHIPPING_FEE;
        }

        return self::$shippingFee;
    }

    public static function freeShippingMin(): int
    {
        if (self::$freeShippingMin === null) {
            $value = Setting::value('free_shipping_min');
            self::$freeShippingMin = $value !== null && is_numeric($value)
                ? (int) $value
                : self::FREE_SHIPPING_MIN;
        }

        return self::$freeShippingMin;
    }

    // ------------------------------------------------------------------
    // Money math
    // ------------------------------------------------------------------

    public static function lineOriginal(int $price, int $discountPct): int
    {
        if ($discountPct <= 0) {
            return $price;
        }

        return (int) round($price / (1 - $discountPct / 100));
    }

    // ------------------------------------------------------------------
    // Promo codes
    // ------------------------------------------------------------------

    /**
     * Validate a promo code the way POST /cart/validate-promo does.
     * Throws an HttpResponseException carrying the spec error envelope.
     */
    public static function validatePromo(string $code): PromoCode
    {
        $clean = strtoupper(trim($code));

        if ($clean === '') {
            self::fail('VALIDATION_ERROR', 'کد تخفیف را وارد کنید.', 400, [
                'code' => ['کد تخفیف را وارد کنید.'],
            ]);
        }

        $promo = PromoCode::query()->where('code', $clean)->first();

        if (! $promo) {
            self::fail('PROMO_NOT_FOUND', 'کد تخفیف معتبر نیست.', 404);
        }

        return self::validatePromoState($promo);
    }

    /** Null/blank code → null (no promo); otherwise validatePromo(). */
    public static function resolvePromo(?string $code, bool $lock = false): ?PromoCode
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        if (! $lock) {
            return self::validatePromo($code);
        }

        // Locked re-check inside the order transaction (used_count race).
        $clean = strtoupper(trim($code));
        $promo = PromoCode::query()->where('code', $clean)->lockForUpdate()->first();

        if (! $promo) {
            self::fail('PROMO_NOT_FOUND', 'کد تخفیف معتبر نیست.', 404);
        }

        return self::validatePromoState($promo);
    }

    private static function validatePromoState(PromoCode $promo): PromoCode
    {
        if (! $promo->is_active) {
            self::fail('PROMO_INACTIVE', 'کد تخفیف فعال نیست.', 409);
        }

        $now = now();

        if ($promo->starts_at && $now->lt($promo->starts_at)) {
            self::fail('PROMO_INACTIVE', 'کد تخفیف هنوز فعال نشده است.', 409);
        }

        if ($promo->ends_at && $now->gt($promo->ends_at)) {
            self::fail('PROMO_EXPIRED', 'مهلت استفاده از کد تخفیف به پایان رسیده است.', 409);
        }

        if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses) {
            self::fail('PROMO_USAGE_LIMIT', 'ظرفیت استفاده از این کد تخفیف تکمیل شده است.', 409);
        }

        return $promo;
    }

    // ------------------------------------------------------------------
    // Item resolution (catalog → priced line)
    // ------------------------------------------------------------------

    /**
     * Resolve one catalog row to a priced line, or null when the kind is
     * unknown or the row does not exist. Titles/subtitles mirror the
     * frontend cart items (SimShopView, PhonesView, AccessoriesView,
     * LandlineView, DomainView).
     *
     * @return array{kind:string,item_id:int|string,title:string,subtitle:string|null,price:int,discount_pct:int,is_available:bool,stock:int|null}|null
     */
    public static function tryResolveItem(string $kind, mixed $id, bool $lock = false): ?array
    {
        if (! in_array($kind, self::KINDS, true)) {
            return null;
        }

        $row = match ($kind) {
            'sim' => self::findLocked(Sim::with('operator'), $id, $lock),
            'phone' => self::findLocked(Phone::query(), $id, $lock),
            'accessory' => self::findLocked(Accessory::with('category'), $id, $lock),
            'landline' => self::findLocked(Landline::query(), $id, $lock),
            'domain' => self::findLocked(Domain::query(), $id, $lock),
            'pack' => self::findLocked(SimPack::with('operator'), $id, $lock),
        };

        if (! $row) {
            return null;
        }

        return match ($kind) {
            'sim' => [
                'kind' => 'sim',
                'item_id' => (int) $row->id,
                'title' => $row->number,
                'subtitle' => ($row->operator?->name ?? '').' — '.($row->type === 'permanent' ? 'دائمی' : 'اعتباری'),
                'price' => (int) $row->price,
                'discount_pct' => (int) $row->discount_pct,
                'is_available' => (bool) $row->is_available,
                'stock' => null,
            ],
            'phone' => [
                'kind' => 'phone',
                'item_id' => (string) $row->id,
                'title' => $row->model,
                'subtitle' => $row->brand,
                'price' => (int) $row->price,
                'discount_pct' => (int) $row->discount_pct,
                'is_available' => (bool) $row->is_available,
                'stock' => (int) $row->stock,
            ],
            'accessory' => [
                'kind' => 'accessory',
                'item_id' => (string) $row->id,
                'title' => $row->name,
                'subtitle' => trim(($row->brand ? $row->brand.' — ' : '').($row->category?->label ?? ''), ' —'),
                'price' => (int) $row->price,
                'discount_pct' => (int) $row->discount_pct,
                'is_available' => (bool) $row->is_available,
                'stock' => (int) $row->stock,
            ],
            'landline' => [
                'kind' => 'landline',
                'item_id' => (string) $row->id,
                'title' => $row->number,
                'subtitle' => 'تلفن ثابت '.$row->city.' — '.$row->status,
                'price' => (int) $row->price,
                'discount_pct' => 0,
                'is_available' => (bool) $row->is_available,
                'stock' => null,
            ],
            'domain' => [
                'kind' => 'domain',
                'item_id' => (string) $row->id,
                'title' => $row->name,
                'subtitle' => 'دامنه — '.$row->status,
                'price' => (int) $row->price,
                'discount_pct' => 0,
                'is_available' => (bool) $row->is_available,
                'stock' => null,
            ],
            'pack' => [
                'kind' => 'pack',
                'item_id' => (string) $row->id,
                'title' => $row->title,
                'subtitle' => ($row->operator?->name ?? '').' — پک سیم‌کارت',
                'price' => (int) $row->price,
                'discount_pct' => (int) $row->discount_pct,
                'is_available' => (bool) $row->is_available,
                'stock' => (int) $row->stock,
            ],
        };
    }

    private static function findLocked(mixed $query, mixed $id, bool $lock): mixed
    {
        if ($lock) {
            $query = $query->lockForUpdate();
        }

        return $query->find($id);
    }

    // ------------------------------------------------------------------
    // Full pricing of a client-sent item list
    // ------------------------------------------------------------------

    /**
     * Price a list of ['kind' => ..., 'id' => ..., 'qty' => ...] lines.
     * Client-sent prices are ignored — every line is re-priced from the DB.
     * Duplicate (kind, id) lines are merged (qty summed), like the
     * frontend cart does for one key.
     *
     * @param  array<int, array{kind:string,id:mixed,qty?:int}>  $items
     * @param  int  $missingStatus  HTTP status for unknown/unavailable items
     *                              (400 for shipping-quote, 409 for orders)
     * @param  User|null  $user  Ordering user (null for guests) — the group
     *                           discount is read from the DB via the user's
     *                           group_id; never from client input.
     *
     * @return array{items:array,subtotal:int,items_discount:int,promo:array|null,promo_model:PromoCode|null,promo_discount:int,group:array|null,group_discount:int,shipping:int,payable:int,free_shipping_min:int,currency:string}
     */
    public static function priceItems(array $items, ?string $promoCode = null, int $missingStatus = 400, bool $lock = false, ?User $user = null): array
    {
        $merged = [];

        foreach ($items as $index => $item) {
            $kind = $item['kind'] ?? null;
            $id = $item['id'] ?? null;
            $qty = (int) ($item['qty'] ?? 1);

            if (! in_array($kind, self::KINDS, true)) {
                self::fail('VALIDATION_ERROR', 'نوع کالا معتبر نیست.', 400, [
                    "items.$index.kind" => ['نوع کالا معتبر نیست.'],
                ]);
            }

            if ($id === null || $id === '') {
                self::fail('VALIDATION_ERROR', 'کالا مشخص نشده است.', 400, [
                    "items.$index.id" => ['کالا مشخص نشده است.'],
                ]);
            }

            if ($qty < 1) {
                self::fail('VALIDATION_ERROR', 'تعداد کالا باید حداقل ۱ باشد.', 400, [
                    "items.$index.qty" => ['تعداد کالا باید حداقل ۱ باشد.'],
                ]);
            }

            if (in_array($kind, self::UNIQUE_KINDS, true) && $qty !== 1) {
                self::fail('VALIDATION_ERROR', 'تعداد این کالا فقط ۱ عدد است.', 400, [
                    "items.$index.qty" => ['تعداد این کالا فقط ۱ عدد است.'],
                ]);
            }

            $key = $kind.'::'.(string) $id;

            if (isset($merged[$key])) {
                $merged[$key]['qty'] += $qty;
            } else {
                $merged[$key] = ['kind' => $kind, 'id' => $id, 'qty' => $qty, 'index' => $index];
            }
        }

        // A merged unique-kind line may now exceed qty 1 (same SIM twice).
        foreach ($merged as $line) {
            if (in_array($line['kind'], self::UNIQUE_KINDS, true) && $line['qty'] !== 1) {
                self::fail('VALIDATION_ERROR', 'تعداد این کالا فقط ۱ عدد است.', 400, [
                    "items.{$line['index']}.qty" => ['تعداد این کالا فقط ۱ عدد است.'],
                ]);
            }
        }

        $promo = self::resolvePromo($promoCode, $lock);
        $lines = [];
        $subtotal = 0;
        $itemsDiscount = 0;

        foreach ($merged as $line) {
            $resolved = self::tryResolveItem($line['kind'], $line['id'], $lock);

            if (! $resolved || ! $resolved['is_available']) {
                self::fail(
                    $missingStatus === 409 ? 'OUT_OF_STOCK' : 'VALIDATION_ERROR',
                    'این کالا دیگر موجود نیست.',
                    $missingStatus,
                    ["items.{$line['index']}" => ['این کالا دیگر موجود نیست.']]
                );
            }

            if (in_array($line['kind'], self::STOCK_KINDS, true)
                && $resolved['stock'] !== null
                && $resolved['stock'] < $line['qty']) {
                self::fail(
                    $missingStatus === 409 ? 'OUT_OF_STOCK' : 'VALIDATION_ERROR',
                    'این کالا دیگر موجود نیست.',
                    $missingStatus,
                    ["items.{$line['index']}" => ['این کالا دیگر موجود نیست.']]
                );
            }

            $original = self::lineOriginal($resolved['price'], $resolved['discount_pct']);
            $lineTotal = $resolved['price'] * $line['qty'];

            $subtotal += $lineTotal;
            $itemsDiscount += ($original - $resolved['price']) * $line['qty'];

            $lines[] = [
                'kind' => $resolved['kind'],
                'item_id' => $resolved['item_id'],
                'title' => $resolved['title'],
                'subtitle' => $resolved['subtitle'],
                'qty' => $line['qty'],
                'price' => $resolved['price'],
                'discount_pct' => $resolved['discount_pct'],
                'original_price' => $original,
                'line_total' => $lineTotal,
            ];
        }

        $promoDiscount = 0;
        $promoData = null;

        if ($promo) {
            $promoDiscount = (int) round(($subtotal - $itemsDiscount) * $promo->percent / 100);
            $promoData = ['code' => $promo->code, 'percent' => (int) $promo->percent];
        }

        // Group discount — AFTER the promo discount, from the DB only.
        $groupDiscount = 0;
        $groupData = null;

        if ($user !== null && $user->group_id) {
            $group = UserGroup::query()->find($user->group_id);

            if ($group !== null && $group->discount_percent > 0) {
                $percent = max(0, min(100, (int) $group->discount_percent));
                $base = $subtotal - $itemsDiscount - $promoDiscount;
                $groupDiscount = $base > 0 ? (int) round($base * $percent / 100) : 0;
                $groupData = [
                    'id' => $group->id,
                    'name' => $group->name,
                    'discount_percent' => $percent,
                ];
            }
        }

        $totalDiscount = $itemsDiscount + $promoDiscount + $groupDiscount;
        $shipping = 0;

        if ($lines !== []) {
            $shipping = ($subtotal - $totalDiscount) >= self::freeShippingMin()
                ? 0
                : self::shippingFee();
        }

        return [
            'items' => $lines,
            'subtotal' => $subtotal,
            'items_discount' => $itemsDiscount,
            'promo' => $promoData,
            'promo_model' => $promo,
            'promo_discount' => $promoDiscount,
            'group' => $groupData,
            'group_discount' => $groupDiscount,
            'shipping' => $shipping,
            'payable' => $subtotal - $totalDiscount + $shipping,
            'free_shipping_min' => self::freeShippingMin(),
            'currency' => self::CURRENCY,
        ];
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private static function fail(string $code, string $message, int $status, array $fields = []): never
    {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        throw new HttpResponseException(
            response()->json(['ok' => false, 'error' => $error], $status)
        );
    }
}
