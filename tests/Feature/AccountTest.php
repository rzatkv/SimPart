<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\OrderMetaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Buyer-panel account endpoints: addresses, favorites, demo wallet.
 */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(OrderMetaSeeder::class);
        $this->seed(ContentSeeder::class);
    }

    private function makeUser(string $mobile = '09123456789'): User
    {
        return User::factory()->create(['mobile' => $mobile]);
    }

    private function tehranIds(): array
    {
        $province = Province::where('name', 'تهران')->firstOrFail();
        $city = City::where('province_id', $province->id)->where('name', 'تهران')->firstOrFail();

        return [$province->id, $city->id];
    }

    private function addressPayload(array $overrides = []): array
    {
        [$provinceId, $cityId] = $this->tehranIds();

        return array_merge([
            'label' => 'خانه',
            'province_id' => $provinceId,
            'city_id' => $cityId,
            'address' => 'خیابان ولیعصر، پلاک ۱۲، واحد ۳',
            'postal_code' => '1511943111',
        ], $overrides);
    }

    // ------------------------------------------------------------------
    // Addresses
    // ------------------------------------------------------------------

    public function test_addresses_require_auth(): void
    {
        $this->getJson('/api/v1/addresses')->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->postJson('/api/v1/addresses', $this->addressPayload())->assertStatus(401);
    }

    public function test_first_address_becomes_default(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/addresses', $this->addressPayload());

        $response->assertCreated()
            ->assertJsonPath('data.label', 'خانه')
            ->assertJsonPath('data.province', 'تهران')
            ->assertJsonPath('data.city', 'تهران')
            ->assertJsonPath('data.is_default', true);
    }

    public function test_address_accepts_province_and_city_names(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/addresses', [
            'label' => 'محل کار',
            'province' => 'اصفهان',
            'city' => 'کاشان',
            'address' => 'خیابان اصلی، پلاک ۱',
        ])->assertCreated()
            ->assertJsonPath('data.province', 'اصفهان')
            ->assertJsonPath('data.city', 'کاشان');
    }

    public function test_new_default_address_unsets_previous_default(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/v1/addresses', $this->addressPayload())
            ->json('data.id');

        $second = $this->postJson('/api/v1/addresses', $this->addressPayload([
            'label' => 'محل کار', 'is_default' => true,
        ]))->assertCreated()->json('data.id');

        $this->assertFalse(Address::find($first)->is_default);
        $this->assertTrue(Address::find($second)->is_default);

        // set-default endpoint flips it back.
        $this->postJson("/api/v1/addresses/$first/set-default")->assertOk()
            ->assertJsonPath('data.is_default', true);
        $this->assertFalse(Address::find($second)->is_default);
    }

    public function test_address_validation(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        [$provinceId, $cityId] = $this->tehranIds();
        $shirazId = City::where('name', 'شیراز')->value('id');

        $this->postJson('/api/v1/addresses', $this->addressPayload(['label' => '']))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.label.0', 'عنوان آدرس را وارد کنید.');

        $this->postJson('/api/v1/addresses', $this->addressPayload(['postal_code' => '123']))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.postal_code.0', 'کد پستی باید ۱۰ رقم باشد.');

        $this->postJson('/api/v1/addresses', $this->addressPayload(['city_id' => $shirazId]))
            ->assertStatus(400)
            ->assertJsonPath('error.fields.city_id.0', 'شهر را انتخاب کنید.');
    }

    public function test_update_and_delete_address(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/v1/addresses', $this->addressPayload())->json('data.id');
        $second = $this->postJson('/api/v1/addresses', $this->addressPayload(['label' => 'دوم']))
            ->json('data.id');

        $this->putJson("/api/v1/addresses/$second", ['label' => 'محل کار'])
            ->assertOk()
            ->assertJsonPath('data.label', 'محل کار');

        // Deleting the default promotes the oldest remaining address.
        $this->deleteJson("/api/v1/addresses/$first")->assertOk()
            ->assertJsonPath('data.message', 'آدرس حذف شد.');
        $this->assertTrue(Address::find($second)->is_default);

        // Another user's address is invisible (404, not 403 leak).
        $other = $this->makeUser('09111111111');
        Sanctum::actingAs($other);
        $this->deleteJson("/api/v1/addresses/$second")->assertStatus(404);
        $this->getJson('/api/v1/addresses')->assertOk()->assertJsonCount(0, 'data');
    }

    // ------------------------------------------------------------------
    // Favorites
    // ------------------------------------------------------------------

    public function test_favorites_require_auth(): void
    {
        $this->getJson('/api/v1/favorites')->assertStatus(401);
        $this->postJson('/api/v1/favorites', ['kind' => 'phone', 'item_key' => 'a55'])
            ->assertStatus(401);
    }

    public function test_add_list_and_remove_favorite(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/favorites', ['kind' => 'phone', 'item_key' => 'a55']);

        $response->assertCreated()
            ->assertJsonPath('data.kind', 'phone')
            ->assertJsonPath('data.item_key', 'a55')
            ->assertJsonPath('data.title', 'Galaxy A55 5G')
            ->assertJsonPath('data.subtitle', 'سامسونگ')
            ->assertJsonPath('data.price', 21500000)
            ->assertJsonPath('data.available', true);

        $id = $response->json('data.id');

        // Re-adding is idempotent — no duplicate row.
        $this->postJson('/api/v1/favorites', ['kind' => 'phone', 'item_key' => 'a55'])
            ->assertOk()
            ->assertJsonPath('data.id', $id);
        $this->assertSame(1, DB::table('favorites')->where('user_id', $user->id)->count());

        $this->postJson('/api/v1/favorites', ['kind' => 'sim', 'item_key' => '13'])
            ->assertCreated()
            ->assertJsonPath('data.title', '0912 018 1894')
            ->assertJsonPath('data.subtitle', 'همراه اول — دائمی');

        $this->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $this->deleteJson("/api/v1/favorites/$id")->assertOk()
            ->assertJsonPath('data.message', 'از علاقه‌مندی‌ها حذف شد.');
        $this->getJson('/api/v1/favorites')->assertJsonCount(1, 'data.data');
    }

    public function test_add_favorite_unknown_item_returns_404(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/favorites', ['kind' => 'phone', 'item_key' => 'nope'])
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // Demo wallet
    // ------------------------------------------------------------------

    public function test_wallet_requires_auth(): void
    {
        $this->getJson('/api/v1/wallet')->assertStatus(401);
        $this->postJson('/api/v1/wallet/topup', ['amount' => 100000])->assertStatus(401);
    }

    public function test_wallet_topup_is_demo_credit_only(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/wallet')->assertOk()
            ->assertJsonPath('data.balance', 0)
            ->assertJsonPath('data.currency', 'تومان');

        $this->postJson('/api/v1/wallet/topup', ['amount' => 250000])
            ->assertOk()
            ->assertJsonPath('data.balance', 250000)
            ->assertJsonPath('data.transaction.type', 'credit')
            ->assertJsonPath('data.transaction.amount', 250000)
            ->assertJsonPath('data.transaction.description', 'شارژ آزمایشی کیف پول');

        $this->postJson('/api/v1/wallet/topup', ['amount' => 50000])
            ->assertOk()
            ->assertJsonPath('data.balance', 300000);

        $this->getJson('/api/v1/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('data.balance', 300000)
            ->assertJsonCount(2, 'data.transactions.data');
    }

    public function test_wallet_topup_validates_amount(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/wallet/topup', ['amount' => 999])
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->postJson('/api/v1/wallet/topup', [])
            ->assertStatus(400)
            ->assertJsonPath('error.fields.amount.0', 'مبلغ شارژ را وارد کنید.');
    }

    public function test_orders_do_not_charge_the_wallet(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/wallet/topup', ['amount' => 100000])->assertOk();

        $this->postJson('/api/v1/orders', [
            'items' => [['kind' => 'domain', 'id' => 'dm1', 'qty' => 1]],
            'customer' => [
                'name' => 'رضا کریمی',
                'mobile' => '09123456789',
                'province' => 'تهران',
                'city' => 'تهران',
                'address' => 'خیابان گاندی جنوبی، کوچه ۱۲',
            ],
            'delivery_slot' => 'فردا، ساعت ۹ تا ۱۲',
        ])->assertCreated();

        // Balance untouched by the order — demo wallet only.
        $this->getJson('/api/v1/wallet')->assertOk()->assertJsonPath('data.balance', 100000);
        $this->assertSame(1, DB::table('wallet_transactions')->count());
    }
}
