<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class AssignUserToGroupRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', Rule::exists('user_groups', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'group_id.required' => 'گروه کاربری را انتخاب کنید.',
            'group_id.exists' => 'گروه کاربری انتخاب‌شده وجود ندارد.',
        ];
    }
}
