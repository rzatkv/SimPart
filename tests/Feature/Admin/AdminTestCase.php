<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketDepartment;
use App\Models\TicketMessage;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\OrderMetaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Shared setup for the admin API tests.
 *
 * BE-AUTH contract — VERIFIED against the landed files (2026-12-05 ~22:2x):
 * - App\Models\Admin: name / email / password / role / is_active /
 *   dashboard_layout (JSON/array cast), Sanctum HasApiTokens.
 * - config/auth.php: guard 'admin' (driver sanctum, provider admins).
 * - EnsureAdmin ('admin.auth') resolves auth('admin') and answers 401
 *   {ok:false, error:{code:UNAUTHENTICATED}}; RequireAdminRole
 *   ('admin.role') answers 403 FORBIDDEN on a wrong role.
 * Tests therefore authenticate with Sanctum::actingAs($admin, ['*'],
 * 'admin') — the DEFAULT 'sanctum' guard would NOT satisfy EnsureAdmin.
 */
abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(OrderMetaSeeder::class);
        $this->seed(ContentSeeder::class);
    }

    protected function makeAdmin(string $role = 'admin'): Admin
    {
        // forceCreate: bypasses $fillable so the test does not depend on
        // BE-AUTH's fillable list, only on the column names in the contract.
        return Admin::forceCreate([
            'name' => 'مدیر تست',
            'email' => 'admin-'.$role.'-'.Str::random(6).'@simpart.test',
            'password' => Hash::make('secret123'),
            'role' => $role,
        ]);
    }

    /** Authenticate as an admin of the given role; returns the admin. */
    protected function loginAs(string $role = 'admin'): Admin
    {
        $admin = $this->makeAdmin($role);
        // Guard 'admin' (not the default 'sanctum'): EnsureAdmin only
        // accepts auth('admin')->user().
        Sanctum::actingAs($admin, ['*'], 'admin');

        return $admin;
    }

    protected function makeOrder(array $overrides = [], array $items = []): Order
    {
        $order = Order::create(array_merge([
            'code' => 'SP-'.random_int(100000, 999999),
            'user_id' => null,
            'status' => 'ثبت شده',
            'subtotal' => 1000000,
            'items_discount' => 0,
            'promo_code' => null,
            'promo_discount' => 0,
            'shipping' => 39000,
            'payable' => 1039000,
            'customer_name' => 'رضا کریمی',
            'customer_mobile' => '09123456789',
            'province' => 'تهران',
            'city' => 'تهران',
            'address' => 'خیابان گاندی جنوبی، کوچه ۱۲',
            'postal_code' => '1511111111',
            'delivery_slot' => 'فردا، ساعت ۹ تا ۱۲',
        ], $overrides));

        foreach ($items as $item) {
            $order->items()->create(array_merge([
                'kind' => 'phone',
                'item_id' => 'a55',
                'title' => 'Galaxy A55 5G',
                'subtitle' => null,
                'qty' => 1,
                'price' => 1000000,
                'discount_pct' => 0,
                'line_total' => 1000000,
            ], $item));
        }

        return $order;
    }

    protected function makeTicket(array $overrides = [], ?User $user = null): Ticket
    {
        $user ??= User::factory()->create();
        $departmentId = TicketDepartment::where('slug', 'technical')->value('id');

        $ticket = Ticket::create(array_merge([
            'user_id' => $user->id,
            'department_id' => $departmentId,
            'title' => 'سیم‌کارت من فعال نمی‌شود',
            'section' => 'فعال‌سازی',
            'status' => Ticket::STATUS_OPEN,
        ], $overrides));

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'body' => 'سلام، سیم‌کارت را دریافت کردم ولی فعال نمی‌شود.',
        ]);

        return $ticket;
    }
}
