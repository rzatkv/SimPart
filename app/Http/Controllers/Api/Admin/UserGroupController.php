<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\AssignUserGroupRequest;
use App\Http\Requests\Api\Admin\AssignUserToGroupRequest;
use App\Http\Requests\Api\Admin\StoreUserGroupRequest;
use App\Http\Requests\Api\Admin\UpdateUserGroupRequest;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin user groups (گروه‌های کاربری): CRUD + member assignment.
 * Deleting a group moves its members to the default group
 * («مشتریان عادی»); the default group itself cannot be deleted.
 */
class UserGroupController extends AdminBaseController
{
    public function index(Request $request): JsonResponse
    {
        $groups = UserGroup::query()->withCount('users')->orderBy('id')
            ->paginate($this->perPage($request));
        $items = $groups->getCollection()->map(fn (UserGroup $group) => $group->toArray())->all();

        return $this->ok($this->paginatorArray($groups, $items));
    }

    public function show(UserGroup $group): JsonResponse
    {
        $data = $group->loadCount('users')->toArray();

        return $this->ok($data);
    }

    public function store(StoreUserGroupRequest $request): JsonResponse
    {
        $group = DB::transaction(function () use ($request) {
            $data = $request->validated();

            if (! empty($data['is_default'])) {
                UserGroup::query()->where('is_default', true)->update(['is_default' => false]);
            }

            return UserGroup::create($data);
        });

        // fresh(): DB defaults (discount_percent=0, is_default=false)
        // are not on the in-memory model until re-read.
        return $this->ok($group->fresh()->loadCount('users')->toArray(), 201);
    }

    public function update(UpdateUserGroupRequest $request, UserGroup $group): JsonResponse
    {
        $group = DB::transaction(function () use ($request, $group) {
            $data = $request->validated();

            if (! empty($data['is_default'])) {
                UserGroup::query()->where('is_default', true)
                    ->where('id', '!=', $group->id)
                    ->update(['is_default' => false]);
            }

            $group->update($data);

            return $group->fresh();
        });

        return $this->ok($group->loadCount('users')->toArray());
    }

    public function destroy(UserGroup $group): JsonResponse
    {
        if ($group->is_default) {
            return $this->fail('VALIDATION_ERROR', 'گروه پیش‌فرض قابل حذف نیست.', 400, [
                'group' => ['گروه پیش‌فرض قابل حذف نیست.'],
            ]);
        }

        DB::transaction(function () use ($group): void {
            $default = UserGroup::defaultGroup();

            User::query()->where('group_id', $group->id)
                ->update(['group_id' => $default->id]);

            $group->delete();
        });

        return $this->ok(['message' => 'گروه حذف شد؛ اعضا به گروه پیش‌فرض منتقل شدند.']);
    }

    /** Paginated members of a group (own data only — no passwords). */
    public function members(Request $request, UserGroup $group): JsonResponse
    {
        $users = User::query()->where('group_id', $group->id)
            ->orderBy('id')
            ->paginate($this->perPage($request));

        $items = $users->getCollection()->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'group_id' => $user->group_id,
            'created_at' => $user->created_at,
        ])->all();

        return $this->ok($this->paginatorArray($users, $items));
    }

    /** Bulk-assign users to this group. */
    public function assign(AssignUserGroupRequest $request, UserGroup $group): JsonResponse
    {
        $count = User::query()->whereIn('id', $request->validated()['user_ids'])
            ->update(['group_id' => $group->id]);

        return $this->ok([
            'message' => $count.' کاربر به گروه «'.$group->name.'» منتقل شد.',
            'group' => $group->loadCount('users')->toArray(),
            'assigned_count' => $count,
        ]);
    }

    /** Assign one user to a group. */
    public function assignUser(AssignUserToGroupRequest $request, User $user): JsonResponse
    {
        $group = UserGroup::query()->findOrFail($request->validated()['group_id']);
        $user->forceFill(['group_id' => $group->id])->save();

        return $this->ok([
            'message' => 'کاربر به گروه «'.$group->name.'» منتقل شد.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'mobile' => $user->mobile,
                'group_id' => $user->group_id,
            ],
            'group' => $group->toArray(),
        ]);
    }
}
