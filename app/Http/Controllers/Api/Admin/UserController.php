<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Admin users: list / show / toggle-active (admin only — route).
 *
 * NOTE: the users table had no is_active column in the v1 schema, so this
 * agent ships migration 2026_12_05_220000_add_is_active_to_users_table
 * (boolean, default true). toggle-active answers 500 SERVER_ERROR if that
 * migration has not run yet, instead of failing on an unknown column.
 */
class UserController extends AdminBaseController
{
    // ------------------------------------------------------------------
    // GET /users (+?search)
    // ------------------------------------------------------------------

    public function index(Request $request): JsonResponse
    {
        $query = User::query()->latest();

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('name', 'like', '%'.$search.'%')
                    ->orWhere('mobile', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $users = $query->paginate($this->perPage($request));
        $items = $users->getCollection()->map(fn (User $user) => $this->userArray($user))->all();

        return $this->ok($this->paginatorArray($users, $items));
    }

    // ------------------------------------------------------------------
    // GET /users/{user} — show + orders count
    // ------------------------------------------------------------------

    public function show(User $user): JsonResponse
    {
        return $this->ok(array_merge(
            $this->userArray($user),
            // No orders() relation on the User model — count directly.
            ['orders_count' => Order::query()->where('user_id', $user->id)->count()]
        ));
    }

    // ------------------------------------------------------------------
    // PATCH /users/{user}/toggle-active — admin only (route).
    // ------------------------------------------------------------------

    public function toggleActive(User $user): JsonResponse
    {
        if (! Schema::hasColumn('users', 'is_active')) {
            return $this->fail(
                'SERVER_ERROR',
                'ستون فعال‌بودن کاربر در پایگاه‌داده موجود نیست؛ مهاجرت مربوطه را اجرا کنید.',
                500
            );
        }

        // Direct assignment (not mass-assignment): is_active is intentionally
        // not in the User model's fillable list.
        $user->is_active = ! (bool) $user->is_active;
        $user->save();

        return $this->ok($this->userArray($user->fresh()));
    }

    private function userArray(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'is_active' => (bool) ($user->is_active ?? true),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
