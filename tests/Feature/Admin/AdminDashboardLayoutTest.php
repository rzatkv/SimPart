<?php

namespace Tests\Feature\Admin;

/**
 * Per-admin dashboard layout: GET + PUT, own layout only.
 */
class AdminDashboardLayoutTest extends AdminTestCase
{
    public function test_get_returns_empty_layout_by_default(): void
    {
        $this->loginAs('admin');

        $response = $this->getJson('/api/v1/admin/dashboard-layout');

        $response->assertOk();
        $this->assertSame([], $response->json('data.widgets'));
    }

    public function test_put_stores_widgets_and_get_reads_them_back(): void
    {
        $admin = $this->loginAs('admin');

        $response = $this->putJson('/api/v1/admin/dashboard-layout', [
            'widgets' => [
                ['id' => 'revenue', 'visible' => true, 'size' => 'L'],
                ['id' => 'orders', 'visible' => true, 'size' => 'M'],
                ['id' => 'tickets', 'visible' => false, 'size' => 'S'],
            ],
        ]);

        $response->assertOk();
        $this->assertCount(3, $response->json('data.widgets'));
        $this->assertSame('L', $response->json('data.widgets.0.size'));

        $stored = $admin->fresh()->dashboard_layout;
        $this->assertIsArray($stored);
        $this->assertSame('tickets', $stored[2]['id']);
        $this->assertFalse($stored[2]['visible']);

        $this->getJson('/api/v1/admin/dashboard-layout')
            ->assertOk()
            ->assertJsonCount(3, 'data.widgets');
    }

    public function test_layout_is_per_admin(): void
    {
        $first = $this->loginAs('admin');
        $this->putJson('/api/v1/admin/dashboard-layout', [
            'widgets' => [['id' => 'revenue', 'visible' => true, 'size' => 'L']],
        ])->assertOk();

        // A second admin starts with an empty layout.
        $this->loginAs('manager');
        $this->getJson('/api/v1/admin/dashboard-layout')
            ->assertOk()
            ->assertJsonPath('data.widgets', []);
    }

    public function test_invalid_widget_size_or_visible_is_rejected(): void
    {
        $this->loginAs('viewer');

        $this->putJson('/api/v1/admin/dashboard-layout', [
            'widgets' => [['id' => 'revenue', 'visible' => true, 'size' => 'XL']],
        ])->assertStatus(400);

        $this->putJson('/api/v1/admin/dashboard-layout', [
            'widgets' => [['id' => 'revenue', 'visible' => 'yes', 'size' => 'M']],
        ])->assertStatus(400);

        $this->putJson('/api/v1/admin/dashboard-layout', ['widgets' => 'nope'])
            ->assertStatus(400);
    }
}
