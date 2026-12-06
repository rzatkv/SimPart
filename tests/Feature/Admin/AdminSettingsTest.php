<?php

namespace Tests\Feature\Admin;

/**
 * Admin settings: read (admin,manager) / write (admin only).
 */
class AdminSettingsTest extends AdminTestCase
{
    public function test_admin_can_read_all_settings_and_promo_codes(): void
    {
        $this->loginAs('admin');

        $response = $this->getJson('/api/v1/admin/settings');

        $response->assertOk();
        $this->assertSame(39000, $response->json('data.settings.shipping_fee'));
        $this->assertSame(1000000, $response->json('data.settings.free_shipping_min'));
        $codes = collect($response->json('data.promo_codes'))->keyBy('code');
        $this->assertSame(10, $codes['SIMPART10']['percent']);
        $this->assertSame(5, $codes['WELCOME5']['percent']);
    }

    public function test_manager_can_read_but_not_write(): void
    {
        $this->loginAs('manager');

        $this->getJson('/api/v1/admin/settings')->assertOk();
        $this->patchJson('/api/v1/admin/settings', ['shipping_fee' => 1000])
            ->assertForbidden();
    }

    public function test_admin_can_update_shipping_fee_and_promo_codes(): void
    {
        $this->loginAs('admin');

        $response = $this->patchJson('/api/v1/admin/settings', [
            'shipping_fee' => 45000,
            'free_shipping_min' => 2000000,
            'site_name' => 'سیم‌پارت',
            'promo_codes' => [
                ['code' => 'SIMPART10', 'percent' => 15, 'is_active' => true],
                ['code' => 'NEW20', 'percent' => 20, 'is_active' => true],
            ],
        ]);

        $response->assertOk();
        $this->assertSame(45000, $response->json('data.settings.shipping_fee'));
        $this->assertSame(2000000, $response->json('data.settings.free_shipping_min'));
        $codes = collect($response->json('data.promo_codes'))->keyBy('code');
        $this->assertSame(15, $codes['SIMPART10']['percent']);
        $this->assertSame(20, $codes['NEW20']['percent']);
        $this->assertDatabaseHas('promo_codes', ['code' => 'NEW20', 'percent' => 20]);
    }

    public function test_negative_shipping_fee_and_out_of_range_percent_are_rejected(): void
    {
        $this->loginAs('admin');

        $this->patchJson('/api/v1/admin/settings', ['shipping_fee' => -1])
            ->assertStatus(400);
        $this->patchJson('/api/v1/admin/settings', [
            'promo_codes' => [['code' => 'BAD', 'percent' => 101]],
        ])->assertStatus(400);
        $this->patchJson('/api/v1/admin/settings', [
            'promo_codes' => [['code' => 'BAD', 'percent' => 0]],
        ])->assertStatus(400);
    }
}
