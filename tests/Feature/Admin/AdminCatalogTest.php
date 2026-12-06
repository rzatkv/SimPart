<?php

namespace Tests\Feature\Admin;

use App\Models\Accessory;
use App\Models\Phone;
use App\Models\Sim;
use App\Models\SimPack;

/**
 * Admin catalog CRUD: SIMs, phones, accessories, SIM packs.
 */
class AdminCatalogTest extends AdminTestCase
{
    // ------------------------------------------------------------------
    // SIMs
    // ------------------------------------------------------------------

    public function test_admin_can_create_sim_and_duplicate_number_is_rejected(): void
    {
        $this->loginAs('admin');
        $operatorId = Sim::query()->first()->operator_id;

        $response = $this->postJson('/api/v1/admin/sims', [
            'operator_id' => $operatorId,
            'number' => '0912 999 8888',
            'type' => 'permanent',
            'price' => 5000000,
            'status' => 'صفر',
            'condition' => 'نقد',
        ]);

        $response->assertCreated();
        $this->assertSame('09129998888', $response->json('data.number_digits'));
        $this->assertDatabaseHas('sims', ['number_digits' => '09129998888']);

        $this->postJson('/api/v1/admin/sims', [
            'operator_id' => $operatorId,
            'number' => '09129998888',
            'type' => 'permanent',
            'price' => 5000000,
        ])->assertStatus(400);
    }

    public function test_admin_can_update_and_delete_a_free_sim(): void
    {
        $this->loginAs('manager');
        $sim = Sim::query()->first();

        $this->patchJson('/api/v1/admin/sims/'.$sim->id, ['price' => 1234567])
            ->assertOk()
            ->assertJsonPath('data.price', 1234567);

        $this->deleteJson('/api/v1/admin/sims/'.$sim->id)
            ->assertOk()
            ->assertJsonPath('data.message', 'سیم‌کارت حذف شد.');
        $this->assertDatabaseMissing('sims', ['id' => $sim->id]);
    }

    public function test_sim_on_active_order_cannot_be_deleted_but_cancelled_can(): void
    {
        $this->loginAs('admin');
        $sim = Sim::query()->first();
        $order = $this->makeOrder([], [[
            'kind' => 'sim', 'item_id' => (string) $sim->id, 'title' => $sim->number,
            'qty' => 1, 'price' => 1000000, 'line_total' => 1000000,
        ]]);

        $this->deleteJson('/api/v1/admin/sims/'.$sim->id)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $order->update(['status' => 'لغو شده']);

        $this->deleteJson('/api/v1/admin/sims/'.$sim->id)->assertOk();
    }

    public function test_sims_list_includes_sold_sims_for_admin(): void
    {
        $this->loginAs('viewer');
        $sim = Sim::query()->first();
        $sim->update(['is_available' => false]);

        // The list orders newest-first (latest id) with 15 per page, and the
        // seeded catalogue holds 40 SIMs — the oldest SIM (id 1) sits on
        // page 3. Request the full page so the assertion tests availability
        // inclusion (the point of this test), not pagination.
        $response = $this->getJson('/api/v1/admin/sims?per_page=50');

        $response->assertOk();
        $this->assertTrue(collect($response->json('data.data'))->contains('id', $sim->id));
    }

    // ------------------------------------------------------------------
    // Phones
    // ------------------------------------------------------------------

    public function test_phone_crud(): void
    {
        $this->loginAs('admin');

        $created = $this->postJson('/api/v1/admin/phones', [
            'id' => 'test-x1', 'brand' => 'سامسونگ', 'model' => 'Galaxy Test X1',
            'price' => 10000000, 'stock' => 7,
        ]);
        $created->assertCreated()->assertJsonPath('data.stock', 7);

        $this->patchJson('/api/v1/admin/phones/test-x1', ['stock' => 3])
            ->assertOk()->assertJsonPath('data.stock', 3);

        $this->getJson('/api/v1/admin/phones/test-x1')->assertOk();

        $this->deleteJson('/api/v1/admin/phones/test-x1')->assertOk();
        $this->assertDatabaseMissing('phones', ['id' => 'test-x1']);
    }

    public function test_phone_create_rejects_duplicate_id(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/v1/admin/phones', [
            'id' => 'a55', 'brand' => 'سامسونگ', 'model' => 'تکراری', 'price' => 1,
        ])->assertStatus(400);
    }

    // ------------------------------------------------------------------
    // Accessories
    // ------------------------------------------------------------------

    public function test_accessory_create_accepts_category_key(): void
    {
        $this->loginAs('admin');

        $response = $this->postJson('/api/v1/admin/accessories', [
            'id' => 'acc-test', 'name' => 'قاب تست', 'category' => 'case',
            'price' => 200000, 'stock' => 4,
        ]);

        $response->assertCreated();
        $this->assertSame('case', $response->json('data.category'));
        $this->assertSame('قاب و کاور', $response->json('data.category_label'));

        $this->deleteJson('/api/v1/admin/accessories/acc-test')->assertOk();
    }

    // ------------------------------------------------------------------
    // SIM packs
    // ------------------------------------------------------------------

    public function test_pack_create_stores_numbers_and_update_replaces_them(): void
    {
        $this->loginAs('admin');
        $operatorId = Sim::query()->first()->operator_id;

        $created = $this->postJson('/api/v1/admin/packs', [
            'id' => 'pk-test', 'title' => 'پک تست', 'operator_id' => $operatorId,
            'price' => 3000000, 'stock' => 5,
            'numbers' => ['0912 111 1111', '0912 222 2222'],
        ]);
        $created->assertCreated();
        $this->assertSame(['0912 111 1111', '0912 222 2222'], $created->json('data.numbers'));

        $updated = $this->patchJson('/api/v1/admin/packs/pk-test', [
            'numbers' => ['0912 333 3333'],
        ]);
        $updated->assertOk();
        $this->assertSame(['0912 333 3333'], $updated->json('data.numbers'));
        // Only this pack's numbers were replaced (the seeded packs keep
        // their own 4 numbers each — never assert a global table count).
        $this->assertSame(1, SimPack::find('pk-test')->numbers()->count());

        $this->deleteJson('/api/v1/admin/packs/pk-test')->assertOk();
    }
}
