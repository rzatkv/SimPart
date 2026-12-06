<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\PromoCode;
use App\Models\Sim;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\OrderMetaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Orders / cart / checkout (API_SPEC.md §3).
 *
 * Catalog rows come from CatalogSeeder (the catalog agent's seeder) so the
 * tests price against the real seed data (SIM 13 = 210,000,000 تومان, …).
 */
class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(OrderMetaSeeder::class);
        $this->seed(ContentSeeder::class);
    }

    private function customer(array $overrides = []): array
    {
        return array_merge([
            'name' => 'رضا کریمی',
            'mobile' => '09123456789',
            'province' => 'تهران',
            'city' => 'تهران',
            'address' => 'خیابان گاندی جنوبی، کوچه ۱۲',
            'postal_code' => '1511111111',
        ], $overrides);
    }

    private function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'items' => [
                ['kind' => 'sim', 'id' => 13, 'qty' => 1],
                ['kind' => 'phone', 'id' => 'a55', 'qty' => 2],
            ],
            'promo_code' => 'SIMPART10',
            'customer' => $this->customer(),
            'delivery_slot' => 'فردا، ساعت ۹ تا ۱۲',
        ], $overrides);
    }

    private function makeUser(string $mobile = '09123456789'): User
    {
        return User::factory()->create(['mobile' => $mobile]);
    }

    // ------------------------------------------------------------------
    // checkout/meta
    // ------------------------------------------------------------------

    public function test_checkout_meta_returns_provinces_cities_slots_and_shipping(): void
    {
        $response = $this->getJson('/api/v1/checkout/meta');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.shipping_fee', 39000)
            ->assertJsonPath('data.free_shipping_min', 1000000)
            ->assertJsonCount(10, 'data.provinces')
            ->assertJsonCount(5, 'data.delivery_slots')
            ->assertJsonPath('data.provinces.0.name', 'تهران')
            ->assertJsonPath('data.provinces.0.cities', ['تهران', 'ری', 'شمیرانات', 'ورامین', 'دماوند'])
            ->assertJsonPath('data.delivery_slots.0', 'فردا، ساعت ۹ تا ۱۲');
    }

    // ------------------------------------------------------------------
    // validate-promo
    // ------------------------------------------------------------------

    public function test_validate_promo_success_and_case_insensitive(): void
    {
        $this->postJson('/api/v1/cart/validate-promo', ['code' => 'SIMPART10'])
            ->assertOk()
            ->assertJsonPath('data.code', 'SIMPART10')
            ->assertJsonPath('data.percent', 10)
            ->assertJsonPath('data.message', 'کد تخفیف اعمال شد.');

        $this->postJson('/api/v1/cart/validate-promo', ['code' => '  welcome5 '])
            ->assertOk()
            ->assertJsonPath('data.code', 'WELCOME5')
            ->assertJsonPath('data.percent', 5);
    }

    public function test_validate_promo_empty_code(): void
    {
        $this->postJson('/api/v1/cart/validate-promo', ['code' => ''])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'کد تخفیف را وارد کنید.');
    }

    public function test_validate_promo_unknown_code(): void
    {
        $this->postJson('/api/v1/cart/validate-promo', ['code' => 'NOPE'])
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'PROMO_NOT_FOUND')
            ->assertJsonPath('error.message', 'کد تخفیف معتبر نیست.');
    }

    public function test_validate_promo_inactive_expired_and_usage_limit(): void
    {
        PromoCode::create(['code' => 'OFF', 'percent' => 20, 'is_active' => false]);
        PromoCode::create(['code' => 'OLD', 'percent' => 20, 'is_active' => true, 'ends_at' => now()->subDay()]);
        PromoCode::create(['code' => 'USED', 'percent' => 20, 'is_active' => true, 'max_uses' => 1, 'used_count' => 1]);

        $this->postJson('/api/v1/cart/validate-promo', ['code' => 'OFF'])
            ->assertStatus(409)->assertJsonPath('error.code', 'PROMO_INACTIVE');
        $this->postJson('/api/v1/cart/validate-promo', ['code' => 'OLD'])
            ->assertStatus(409)->assertJsonPath('error.code', 'PROMO_EXPIRED');
        $this->postJson('/api/v1/cart/validate-promo', ['code' => 'USED'])
            ->assertStatus(409)->assertJsonPath('error.code', 'PROMO_USAGE_LIMIT');
    }

    // ------------------------------------------------------------------
    // shipping-quote
    // ------------------------------------------------------------------

    public function test_shipping_quote_reprices_from_db_and_applies_promo(): void
    {
        // Client sends a deliberately wrong price (1) — the server must
        // ignore it and price SIM 13 from the DB (210,000,000).
        $response = $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [
                ['kind' => 'sim', 'id' => 13, 'qty' => 1, 'price' => 1, 'discount_pct' => 99],
                ['kind' => 'phone', 'id' => 'a55', 'qty' => 2],
            ],
            'promo_code' => 'SIMPART10',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.subtotal', 253000000)
            ->assertJsonPath('data.items_discount', 0)
            ->assertJsonPath('data.promo', ['code' => 'SIMPART10', 'percent' => 10])
            ->assertJsonPath('data.promo_discount', 25300000)
            ->assertJsonPath('data.shipping', 0)
            ->assertJsonPath('data.payable', 227700000)
            ->assertJsonPath('data.items.0.title', '0912 018 1894')
            ->assertJsonPath('data.items.0.subtitle', 'همراه اول — دائمی')
            ->assertJsonPath('data.items.0.price', 210000000)
            ->assertJsonPath('data.items.1.title', 'Galaxy A55 5G')
            ->assertJsonPath('data.items.1.line_total', 43000000);
    }

    public function test_shipping_quote_item_discount_math(): void
    {
        // SIM 8: price 7,500,000 with 15% off → original 8,823,529.
        $response = $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [['kind' => 'sim', 'id' => 8, 'qty' => 1]],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.items.0.original_price', 8823529)
            ->assertJsonPath('data.items_discount', 1323529)
            ->assertJsonPath('data.subtotal', 7500000)
            ->assertJsonPath('data.shipping', 0)
            ->assertJsonPath('data.payable', 6176471);
    }

    public function test_shipping_quote_charges_shipping_below_threshold(): void
    {
        $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [['kind' => 'accessory', 'id' => 'acc1', 'qty' => 1]],
        ])->assertOk()
            ->assertJsonPath('data.subtotal', 450000)
            ->assertJsonPath('data.shipping', 39000)
            ->assertJsonPath('data.payable', 489000);
    }

    public function test_shipping_quote_free_shipping_exactly_at_threshold(): void
    {
        $categoryId = DB::table('accessory_categories')->where('key', 'case')->value('id');

        Accessory::create([
            'id' => 'acc-test',
            'name' => 'کالای آزمایشی',
            'category_id' => $categoryId,
            'brand' => 'عمومی',
            'price' => 550000,
            'discount_pct' => 0,
            'stock' => 10,
            'is_available' => true,
        ]);

        // 550,000 + 450,000 = exactly 1,000,000 → free shipping.
        $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [
                ['kind' => 'accessory', 'id' => 'acc-test', 'qty' => 1],
                ['kind' => 'accessory', 'id' => 'acc1', 'qty' => 1],
            ],
        ])->assertOk()->assertJsonPath('data.shipping', 0);

        // One تومان below the threshold → shipping fee applies.
        Accessory::where('id', 'acc-test')->update(['price' => 549999]);

        $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [
                ['kind' => 'accessory', 'id' => 'acc-test', 'qty' => 1],
                ['kind' => 'accessory', 'id' => 'acc1', 'qty' => 1],
            ],
        ])->assertOk()->assertJsonPath('data.shipping', 39000);
    }

    public function test_shipping_quote_empty_items(): void
    {
        $this->postJson('/api/v1/cart/shipping-quote', ['items' => []])
            ->assertOk()
            ->assertJsonPath('data.subtotal', 0)
            ->assertJsonPath('data.shipping', 0)
            ->assertJsonPath('data.payable', 0);
    }

    public function test_shipping_quote_unknown_and_sold_items(): void
    {
        $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [['kind' => 'sim', 'id' => 9999, 'qty' => 1]],
        ])->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'این کالا دیگر موجود نیست.');

        Sim::where('id', 13)->update(['is_available' => false]);

        $this->postJson('/api/v1/cart/shipping-quote', [
            'items' => [['kind' => 'sim', 'id' => 13, 'qty' => 1]],
        ])->assertStatus(400)
            ->assertJsonPath('error.message', 'این کالا دیگر موجود نیست.');
    }

    // ------------------------------------------------------------------
    // POST /orders
    // ------------------------------------------------------------------

    public function test_create_order_success_guest(): void
    {
        $response = $this->postJson('/api/v1/orders', $this->orderPayload());

        $response->assertCreated()->assertJsonPath('ok', true);

        $order = $response->json('data.order');

        $this->assertMatchesRegularExpression('/^SP-\d{6}$/', $order['code']);
        $this->assertSame('ثبت شده', $order['status']);
        $this->assertSame(253000000, $order['subtotal']);
        $this->assertSame(25300000, $order['discount']);
        $this->assertSame(0, $order['shipping']);
        $this->assertSame(227700000, $order['payable']);
        $this->assertSame('SIMPART10', $order['promo_code']);
        $this->assertSame('فردا، ساعت ۹ تا ۱۲', $order['delivery_slot']);
        $this->assertSame('رضا کریمی', $order['customer']['name']);
        $this->assertMatchesRegularExpression(
            '/^[۰-۹]{4}\/[۰-۹]{2}\/[۰-۹]{2}$/u',
            $order['date_fa']
        );
        $this->assertStringContainsString('+03:30', $order['date_iso']);

        // Side effects: SIM sold, promo counted, items snapshotted.
        $this->assertFalse(Sim::find(13)->is_available);
        $this->assertSame(1, PromoCode::where('code', 'SIMPART10')->value('used_count'));
        $this->assertSame(8, DB::table('phones')->where('id', 'a55')->value('stock'));
        $this->assertDatabaseHas('order_items', [
            'title' => '0912 018 1894', 'price' => 210000000, 'qty' => 1,
        ]);
        $this->assertDatabaseHas('order_items', [
            'title' => 'Galaxy A55 5G', 'price' => 21500000, 'qty' => 2,
        ]);
    }

    public function test_create_order_decrements_phone_stock(): void
    {
        $this->postJson('/api/v1/orders', $this->orderPayload([
            'items' => [['kind' => 'phone', 'id' => 'a55', 'qty' => 2]],
            'promo_code' => null,
        ]))->assertCreated();

        $this->assertSame(8, DB::table('phones')->where('id', 'a55')->value('stock'));
    }

    public function test_create_order_normalizes_persian_digits(): void
    {
        $payload = $this->orderPayload();
        $payload['customer']['mobile'] = '۰۹۱۲۳۴۵۶۷۸۹';
        $payload['customer']['postal_code'] = '۱۵۱۱۱۱۱۱۱۱';

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.order.customer.mobile', '09123456789')
            ->assertJsonPath('data.order.customer.postal_code', '1511111111');
    }

    public function test_create_order_validation_errors(): void
    {
        $cases = [
            'bad mobile' => [
                ['customer' => $this->customer(['mobile' => '123'])],
                'customer.mobile', 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.',
            ],
            'short name' => [
                ['customer' => $this->customer(['name' => 'رض'])],
                'customer.name', 'نام و نام خانوادگی را کامل وارد کنید.',
            ],
            'missing province' => [
                ['customer' => $this->customer(['province' => '', 'city' => ''])],
                'customer.province', 'استان را انتخاب کنید.',
            ],
            'unknown province' => [
                ['customer' => $this->customer(['province' => 'نارنیا', 'city' => 'تهران'])],
                'customer.province', 'استان را انتخاب کنید.',
            ],
            'city outside province' => [
                ['customer' => $this->customer(['province' => 'تهران', 'city' => 'شیراز'])],
                'customer.city', 'شهر را انتخاب کنید.',
            ],
            'bad postal code' => [
                ['customer' => $this->customer(['postal_code' => '123456789'])],
                'customer.postal_code', 'کد پستی باید ۱۰ رقم باشد.',
            ],
            'missing delivery slot' => [
                ['delivery_slot' => ''],
                'delivery_slot', 'زمان تحویل را انتخاب کنید.',
            ],
            'unknown delivery slot' => [
                ['delivery_slot' => 'هفته آینده'],
                'delivery_slot', 'زمان تحویل را انتخاب کنید.',
            ],
            'empty items' => [
                ['items' => []],
                'items', 'سبد خرید خالی است.',
            ],
        ];

        foreach ($cases as $label => [$overrides, $field, $message]) {
            $payload = $this->orderPayload($overrides);

            $response = $this->postJson('/api/v1/orders', $payload);
            $response->assertStatus(400, "case: $label");
            $response->assertJsonPath('error.code', 'VALIDATION_ERROR');
            // assertJsonPath splits on dots, but the fields keys themselves
            // contain dots (e.g. "customer.mobile") — read them directly.
            $this->assertSame($message, $response->json('error.fields')[$field][0] ?? null, "case: $label");
        }
    }

    public function test_create_order_sim_qty_two_rejected(): void
    {
        $response = $this->postJson('/api/v1/orders', $this->orderPayload([
            'items' => [['kind' => 'sim', 'id' => 13, 'qty' => 2]],
        ]));
        $response->assertStatus(400);
        $this->assertSame(
            'تعداد این کالا فقط ۱ عدد است.',
            $response->json('error.fields')['items.0.qty'][0] ?? null
        );
    }

    public function test_create_order_sold_sim_returns_409(): void
    {
        $this->postJson('/api/v1/orders', $this->orderPayload())->assertCreated();

        $this->postJson('/api/v1/orders', $this->orderPayload())
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'OUT_OF_STOCK')
            ->assertJsonPath('error.message', 'این کالا دیگر موجود نیست.');
    }

    public function test_create_order_unknown_promo_returns_404(): void
    {
        $this->postJson('/api/v1/orders', $this->orderPayload(['promo_code' => 'NOPE']))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'PROMO_NOT_FOUND');
    }

    public function test_create_order_snapshots_price_at_order_time(): void
    {
        $code = $this->postJson('/api/v1/orders', $this->orderPayload([
            'items' => [['kind' => 'accessory', 'id' => 'acc1', 'qty' => 1]],
            'promo_code' => null,
        ]))->assertCreated()->json('data.order.code');

        // Catalog price changes afterwards — the order keeps what was paid.
        Accessory::where('id', 'acc1')->update(['price' => 999999]);

        $this->getJson("/api/v1/orders/$code")
            ->assertOk()
            ->assertJsonPath('data.order.items.0.price', 450000)
            ->assertJsonPath('data.order.payable', 489000);
    }

    public function test_create_order_links_authenticated_user(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $code = $this->postJson('/api/v1/orders', $this->orderPayload())
            ->assertCreated()
            ->json('data.order.code');

        $this->assertSame(
            $user->id,
            DB::table('orders')->where('code', $code)->value('user_id')
        );
    }

    // ------------------------------------------------------------------
    // GET /orders/{code} — tracking
    // ------------------------------------------------------------------

    public function test_track_order_accepts_code_variants(): void
    {
        $code = $this->postJson('/api/v1/orders', $this->orderPayload())
            ->assertCreated()
            ->json('data.order.code');

        $digits = substr($code, 3); // e.g. 385434
        // str_replace (not strtr — strtr is single-byte and mangles UTF-8).
        $faDigits = str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            $digits
        );

        foreach ([$code, $digits, 'SP'.$digits, strtolower($code), $faDigits, 'sp-'.$faDigits] as $variant) {
            // rawurlencode: a real browser percent-encodes the Persian
            // digits in the path; the test client does not do it for us.
            $this->getJson('/api/v1/orders/'.rawurlencode($variant))
                ->assertOk()
                ->assertJsonPath('data.order.code', $code);
        }
    }

    public function test_track_unknown_code_returns_404(): void
    {
        $this->getJson('/api/v1/orders/SP-000000')
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'ORDER_NOT_FOUND')
            ->assertJsonPath('error.message', 'سفارشی با این کد یافت نشد.');
    }

    // ------------------------------------------------------------------
    // GET /orders — my orders
    // ------------------------------------------------------------------

    public function test_my_orders_requires_auth(): void
    {
        $this->getJson('/api/v1/orders')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_my_orders_lists_only_own_orders(): void
    {
        $userA = $this->makeUser('09111111111');
        $userB = $this->makeUser('09222222222');

        // A guest order (no acting user yet) must not appear in anyone's list.
        $this->postJson('/api/v1/orders', $this->orderPayload([
            'items' => [['kind' => 'accessory', 'id' => 'acc1', 'qty' => 1]],
            'promo_code' => null,
        ]))->assertCreated();

        Sanctum::actingAs($userA);
        $codeA = $this->postJson('/api/v1/orders', $this->orderPayload([
            'items' => [['kind' => 'domain', 'id' => 'dm1', 'qty' => 1]],
            'promo_code' => null,
        ]))->assertCreated()->json('data.order.code');

        Sanctum::actingAs($userB);
        $codeB = $this->postJson('/api/v1/orders', $this->orderPayload([
            'items' => [['kind' => 'landline', 'id' => 'ln1', 'qty' => 1]],
            'promo_code' => null,
        ]))->assertCreated()->json('data.order.code');

        Sanctum::actingAs($userA);
        $this->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.code', $codeA);

        Sanctum::actingAs($userB);
        $this->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.code', $codeB);
    }

    public function test_my_orders_paginates(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $kinds = [
            ['kind' => 'domain', 'id' => 'dm1'],
            ['kind' => 'domain', 'id' => 'dm2'],
            ['kind' => 'domain', 'id' => 'dm3'],
        ];

        foreach ($kinds as $item) {
            $this->postJson('/api/v1/orders', $this->orderPayload([
                'items' => [$item],
                'promo_code' => null,
            ]))->assertCreated();
        }

        $this->getJson('/api/v1/orders?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('data.meta.total', 3)
            ->assertJsonPath('data.meta.per_page', 2);
    }
}
