<?php

namespace App\Http\Requests\Api\Auth;

/**
 * Profile update. On rond.ir the profile fields are disabled except email,
 * so PATCH /me accepts email ONLY — every other field is ignored.
 */
class UpdateProfileRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // auth('sanctum') resolves from the Bearer header even without
            // the auth:sanctum middleware (see routes/api/auth.php).
            'email' => ['nullable', 'email', 'max:191', 'unique:users,email,'.auth('sanctum')->id()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'نشانی ایمیل معتبر نیست.',
            'email.unique' => 'این نشانی ایمیل قبلاً ثبت شده است.',
        ];
    }
}
