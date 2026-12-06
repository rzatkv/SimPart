<?php

namespace App\Http\Requests\Api\Auth;

class LoginRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => static::cleanMobile($this->input('mobile')),
            'captcha_code' => static::toEnDigits($this->input('captcha_code')),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'mobile' => ['required', 'string', 'regex:'.config('simpart.mobile_pattern', '/^09\d{9}$/')],
            'password' => ['required', 'string'],
        ];

        if (config('simpart.captcha.enabled')) {
            $rules['captcha_key'] = ['required', 'string'];
            $rules['captcha_code'] = ['required', 'string'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'mobile.required' => 'شماره موبایل را وارد کنید.',
            'mobile.regex' => 'شماره موبایل معتبر نیست.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'captcha_key.required' => 'کد امنیتی را وارد کنید.',
            'captcha_code.required' => 'کد امنیتی را وارد کنید.',
        ];
    }
}
