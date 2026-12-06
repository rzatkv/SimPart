<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Accessory;
use App\Models\DeliverySlot;
use App\Models\Domain;
use App\Models\Landline;
use App\Models\Order;
use App\Models\Phone;
use App\Models\PromoCode;
use App\Models\Province;
use App\Models\Sim;
use App\Models\SimPack;
use App\Models\User;
use App\Services\OrderPricing;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Cart/checkout + orders (API_SPEC.md §3).
 *
 * The cart itself stays client-side — the backend only validates and prices
 * what the client sends at checkout time. NO payment anywhere: order
 * registration + SP- tracking only.
 *
 * Auth is checked inline (not via `auth:sanctum` middleware) so a missing
 * token returns the spec error envelope (401 UNAUTHENTICATED) instead of
 * Laravel's default {"message": "Unauthenticated."}.
 */
class OrderController extends Controller
{
    // ------------------------------------------------------------------
    // POST /cart/validate-promo — public
    // ------------------------------------------------------------------

    public function validatePromo(Request $request): JsonResponse
    {
        $promo = OrderPricing::validatePromo((string) $request->input('code', ''));

        return $this->ok([
            'code' => $promo->code,
            'percent' => (int) $promo->percent,
            'message' => 'کد تخفیف اعمال شد.',
        ]);
    }

    // ------------------------------------------------------------------
    // POST /cart/shipping-quote — public
    // ------------------------------------------------------------------

    public function shippingQuote(Request $request): JsonResponse
    {
        $data = $request->all();

        $validator = Validator::make($data, [
            'items' => ['nullable', 'array'],
            'items.*.kind' => ['required', 'string', Rule::in(OrderPricing::KINDS)],
            'items.*.id' => ['required'],
            'items.*.qty' => ['sometimes', 'integer', 'min:1'],
            'promo_code' => ['nullable', 'string'],
        ], [
            'items.*.kind.in' => 'نوع کالا معتبر نیست.',
            'items.*.id.required' => 'کالا مشخص نشده است.',
            'items.*.qty.min' => 'تعداد کالا باید حداقل ۱ باشد.',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $priced = OrderPricing::priceItems(
            $data['items'] ?? [],
            $data['promo_code'] ?? null,
            400
        );

        unset($priced['promo_model']);

        return $this->ok($priced);
    }

    // ------------------------------------------------------------------
    // POST /orders — public (guest allowed; Sanctum optional)
    // ------------------------------------------------------------------

    public function store(Request $request): JsonResponse
    {
        $data = $request->all();

        // Normalize digits the way the frontend does (toEnDigits) before
        // any validation runs.
        $data['customer']['name'] = trim((string) ($data['customer']['name'] ?? ''));
        $data['customer']['mobile'] = $this->toEnDigits((string) ($data['customer']['mobile'] ?? ''));
        $data['customer']['province'] = trim((string) ($data['customer']['province'] ?? ''));
        $data['customer']['city'] = trim((string) ($data['customer']['city'] ?? ''));
        $data['customer']['address'] = trim((string) ($data['customer']['address'] ?? ''));
        $data['customer']['postal_code'] = preg_replace(
            '/\D/',
            '',
            $this->toEnDigits((string) ($data['customer']['postal_code'] ?? ''))
        );
        $data['delivery_slot'] = trim((string) ($data['delivery_slot'] ?? ''));

        $validator = Validator::make($data, [
            'items' => ['required', 'array', 'min:1'],
            'items.*.kind' => ['required', 'string', Rule::in(OrderPricing::KINDS)],
            'items.*.id' => ['required'],
            'items.*.qty' => ['sometimes', 'integer', 'min:1'],
            'promo_code' => ['nullable', 'string'],
            'customer.name' => ['required', 'string', 'min:3'],
            'customer.mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'customer.province' => ['required', 'string', Rule::exists('provinces', 'name')],
            'customer.city' => ['required', 'string'],
            'customer.address' => ['required', 'string', 'min:1'],
            'customer.postal_code' => ['nullable', 'string', 'regex:/^\d{10}$/'],
            'delivery_slot' => ['required', 'string', Rule::exists('delivery_slots', 'label')->where('is_active', true)],
        ], [
            'items.required' => 'سبد خرید خالی است.',
            'items.min' => 'سبد خرید خالی است.',
            'items.*.kind.in' => 'نوع کالا معتبر نیست.',
            'items.*.id.required' => 'کالا مشخص نشده است.',
            'items.*.qty.min' => 'تعداد کالا باید حداقل ۱ باشد.',
            'customer.name.required' => 'نام و نام خانوادگی را کامل وارد کنید.',
            'customer.name.min' => 'نام و نام خانوادگی را کامل وارد کنید.',
            'customer.mobile.required' => 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.',
            'customer.mobile.regex' => 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.',
            'customer.province.required' => 'استان را انتخاب کنید.',
            'customer.province.exists' => 'استان را انتخاب کنید.',
            'customer.city.required' => 'شهر را انتخاب کنید.',
            'customer.address.required' => 'آدرس تحویل را وارد کنید.',
            'customer.postal_code.regex' => 'کد پستی باید ۱۰ رقم باشد.',
            'delivery_slot.required' => 'زمان تحویل را انتخاب کنید.',
            'delivery_slot.exists' => 'زمان تحویل را انتخاب کنید.',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        // The city must belong to the chosen province (cascading rule).
        $province = Province::query()->where('name', $data['customer']['province'])->first();
        $cityOk = $province !== null
            && $province->cities()->where('name', $data['customer']['city'])->exists();

        if (! $cityOk) {
            return $this->fail('VALIDATION_ERROR', 'شهر را انتخاب کنید.', 400, [
                'customer.city' => ['شهر را انتخاب کنید.'],
            ]);
        }

        $user = $request->user('sanctum');

        $order = DB::transaction(function () use ($data, $user) {
            // Re-price from the DB with row locks — never trust client prices.
            // The ordering user is passed so OrderPricing can apply their
            // user-group discount (server-side, from the DB group).
            $priced = OrderPricing::priceItems(
                $data['items'],
                $data['promo_code'] ?? null,
                409,
                true,
                $user
            );

            /** @var PromoCode|null $promo */
            $promo = $priced['promo_model'];

            $order = $this->createOrderWithUniqueCode([
                'user_id' => $user?->id,
                'status' => 'ثبت شده',
                'subtotal' => $priced['subtotal'],
                'items_discount' => $priced['items_discount'],
                'promo_code' => $priced['promo']['code'] ?? null,
                'promo_discount' => $priced['promo_discount'],
                'group_discount' => $priced['group_discount'] ?? 0,
                'shipping' => $priced['shipping'],
                'payable' => $priced['payable'],
                'customer_name' => $data['customer']['name'],
                'customer_mobile' => $data['customer']['mobile'],
                'province' => $data['customer']['province'],
                'city' => $data['customer']['city'],
                'address' => $data['customer']['address'],
                'postal_code' => $data['customer']['postal_code'] !== '' ? $data['customer']['postal_code'] : null,
                'delivery_slot' => $data['delivery_slot'],
            ]);

            foreach ($priced['items'] as $line) {
                $order->items()->create([
                    'kind' => $line['kind'],
                    'item_id' => (string) $line['item_id'],
                    'title' => $line['title'],
                    'subtitle' => $line['subtitle'],
                    'qty' => $line['qty'],
                    'price' => $line['price'],
                    'discount_pct' => $line['discount_pct'],
                    'line_total' => $line['line_total'],
                ]);

                $this->markSold($line['kind'], $line['item_id'], $line['qty']);
            }

            if ($promo) {
                $promo->increment('used_count');
            }

            return $order;
        });

        return $this->ok(['order' => $this->orderResource($order)], 201);
    }

    // ------------------------------------------------------------------
    // GET /orders/{code} — public (track order)
    // ------------------------------------------------------------------

    public function show(string $code): JsonResponse
    {
        $normalized = $this->normalizeCode($code);

        $order = Order::with('items')->where('code', $normalized)->first();

        if (! $order) {
            return $this->fail('ORDER_NOT_FOUND', 'سفارشی با این کد یافت نشد.', 404);
        }

        return $this->ok(['order' => $this->orderResource($order)]);
    }

    // ------------------------------------------------------------------
    // GET /orders — Sanctum (my orders)
    // ------------------------------------------------------------------

    public function index(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $perPage = max(1, min(50, $request->integer('per_page', 15)));

        $orders = Order::with('items')->where('user_id', $user->id)->latest()->paginate($perPage);

        $items = $orders->getCollection()
            ->map(fn (Order $order) => $this->orderResource($order))
            ->all();

        return $this->ok($this->paginatorArray($orders, $items));
    }

    // ------------------------------------------------------------------
    // GET /checkout/meta — public
    // ------------------------------------------------------------------

    public function meta(): JsonResponse
    {
        $provinces = Province::with('cities')->orderBy('sort_order')->get()->map(fn (Province $province) => [
            'name' => $province->name,
            'cities' => $province->cities->pluck('name')->all(),
        ])->all();

        $slots = DeliverySlot::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('label')
            ->all();

        return $this->ok([
            'provinces' => $provinces,
            'delivery_slots' => $slots,
            'shipping_fee' => OrderPricing::shippingFee(),
            'free_shipping_min' => OrderPricing::freeShippingMin(),
        ]);
    }

    // ------------------------------------------------------------------
    // Order helpers
    // ------------------------------------------------------------------

    /**
     * Insert the order, retrying the tracking code on a (rare) collision.
     * Same generator as the frontend makeTrackingCode(): SP- + 6 digits.
     */
    private function createOrderWithUniqueCode(array $attributes): Order
    {
        $attempts = 0;

        while (true) {
            $attempts++;

            try {
                return Order::create(array_merge(
                    $attributes,
                    ['code' => 'SP-'.random_int(100000, 999999)]
                ));
            } catch (QueryException $e) {
                $isDuplicate = $e->getCode() === '23000'
                    && str_contains($e->getMessage(), 'orders_code_unique');

                if (! $isDuplicate || $attempts >= 10) {
                    throw $e;
                }
            }
        }
    }

    /** Unique numbers leave the shop when sold; stock-counted kinds decrement. */
    private function markSold(string $kind, int|string $itemId, int $qty): void
    {
        match ($kind) {
            'sim' => Sim::where('id', $itemId)->update(['is_available' => false]),
            'landline' => Landline::where('id', $itemId)->update(['is_available' => false]),
            'domain' => Domain::where('id', $itemId)->update(['is_available' => false]),
            'phone' => Phone::where('id', $itemId)->decrement('stock', $qty),
            'accessory' => Accessory::where('id', $itemId)->decrement('stock', $qty),
            'pack' => SimPack::where('id', $itemId)->decrement('stock', $qty),
        };
    }

    /** The order object, as POST /orders returns it (plus date_iso). */
    private function orderResource(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'code' => $order->code,
            'status' => $order->status,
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
            'promo_discount' => (int) $order->promo_discount,
            'discount' => (int) $order->discountTotal(),
            'shipping' => (int) $order->shipping,
            'payable' => (int) $order->payable,
            'promo_code' => $order->promo_code,
            'customer' => [
                'name' => $order->customer_name,
                'mobile' => $order->customer_mobile,
                'province' => $order->province,
                'city' => $order->city,
                'address' => $order->address,
                'postal_code' => $order->postal_code,
            ],
            'delivery_slot' => $order->delivery_slot,
            'date_fa' => $this->jalaliDate($order->created_at),
            'date_iso' => $order->created_at->copy()->setTimezone('Asia/Tehran')->toIso8601String(),
        ];
    }

    /**
     * Standard Laravel paginator shape (API_SPEC.md): data/links/meta.
     * Used by every list endpoint in this controller.
     */
    private function paginatorArray(\Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator, array $items): array
    {
        return [
            'data' => $items,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /** Jalali date (fa-IR), e.g. ۱۴۰۵/۰۹/۱۴ — the frontend toLocaleDateString('fa-IR') form. */
    private function jalaliDate($date): string
    {
        // Calendar type 0 = TRADITIONALLY (the IntlDateFormatter::TRADITIONALLY
        // constant is not defined in this PHP/ICU build); combined with the
        // fa_IR@calendar=persian locale it yields the Jalali date.
        $formatter = new \IntlDateFormatter(
            'fa_IR@calendar=persian',
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            'Asia/Tehran',
            0,
            'yyyy/MM/dd'
        );

        $formatted = $formatter->format($date);

        return $formatted === false ? $date->format('Y/m/d') : $formatted;
    }

    /** Tracking-code normalization — mirrors frontend cart.js normalizeCode(). */
    private function normalizeCode(string $input): string
    {
        $en = strtoupper($this->toEnDigits($input));
        $en = preg_replace('/[^A-Z0-9]/', '', $en);

        if ($en === '') {
            return '';
        }

        return str_starts_with($en, 'SP') ? 'SP-'.substr($en, 2) : 'SP-'.$en;
    }

    /** Persian/Arabic digits → English digits (frontend toEnDigits). */
    private function toEnDigits(string $value): string
    {
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

        return str_replace($ar, range(0, 9), str_replace($fa, range(0, 9), $value));
    }

    // ------------------------------------------------------------------
    // Response envelope (API_SPEC.md)
    // ------------------------------------------------------------------

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    private function fail(string $code, string $message, int $status, array $fields = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    private function validationError(\Illuminate\Contracts\Validation\Validator $validator): JsonResponse
    {
        $errors = $validator->errors()->toArray();

        return $this->fail(
            'VALIDATION_ERROR',
            (string) $validator->errors()->first(),
            400,
            $errors
        );
    }

    /**
     * Authenticated user or a 401 spec-envelope response.
     * Uses the Sanctum guard inline (no auth:sanctum middleware) so the
     * failure keeps the {ok:false, error:{code}} shape.
     */
    private function requireUser(Request $request): User
    {
        $user = $request->user('sanctum');

        if (! $user) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                $this->fail('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401)
            );
        }

        return $user;
    }
}
