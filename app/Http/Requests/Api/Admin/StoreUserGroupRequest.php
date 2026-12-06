<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;

class StoreUserGroupRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:1000'],
            'badge' => ['nullable', 'string', 'max:191'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'discount_percent' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام گروه را وارد کنید.',
            'color.regex' => 'رنگ باید یک کد hex معتبر باشد (مثل #0ea5e9).',
            'discount_percent.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_percent.max' => 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.',
        ];
    }
}
