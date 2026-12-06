<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;

class AdminLoginRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'ایمیل را وارد کنید.',
            'email.email' => 'نشانی ایمیل معتبر نیست.',
            'password.required' => 'رمز عبور را وارد کنید.',
        ];
    }
}
