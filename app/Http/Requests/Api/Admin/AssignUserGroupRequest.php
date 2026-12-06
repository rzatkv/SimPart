<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class AssignUserGroupRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', Rule::exists('users', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'user_ids.required' => 'حداقل یک کاربر را انتخاب کنید.',
            'user_ids.min' => 'حداقل یک کاربر را انتخاب کنید.',
            'user_ids.*.exists' => 'یکی از کاربران انتخاب‌شده وجود ندارد.',
        ];
    }
}
