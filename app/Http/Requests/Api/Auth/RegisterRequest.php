<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Validator;

class RegisterRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'family' => is_string($this->input('family')) ? trim($this->input('family')) : $this->input('family'),
            'mobile' => static::cleanMobile($this->input('mobile')),
            'national_code' => static::toEnDigits($this->input('national_code')),
            'representative_national_code' => static::toEnDigits($this->input('representative_national_code')),
            'captcha_code' => static::toEnDigits($this->input('captcha_code')),
        ]);
    }

    public function rules(): array
    {
        $fields = config('simpart.registration.fields', []);
        $min = (int) config('simpart.password_min_length', 6);
        $required = fn (string $field): string => ! empty($fields[$field]['required'] ?? false) ? 'required' : 'nullable';

        $rules = [
            'name' => [$required('name'), 'string', 'min:3', 'max:191'],
            'family' => [$required('family'), 'string', 'min:2', 'max:191'],
            'mobile' => [$required('mobile'), 'string', 'regex:'.config('simpart.mobile_pattern', '/^09\d{9}$/')],
            'national_code' => [$required('national_code'), 'string', 'regex:/^\d{10}$/'],
            'email' => [$required('email'), 'email', 'max:191'],
            'province_id' => [$required('province_id'), 'integer', 'min:1'],
            'city_id' => [$required('city_id'), 'integer', 'min:1'],
            'account_type' => [$required('account_type'), 'string', 'in:'.implode(',', config('simpart.account_types', ['individual', 'legal']))],
            'password' => [$required('password'), 'string', 'min:'.$min, 'confirmed'],
            'terms' => ['accepted'],
            'company_name' => ['nullable', 'string', 'max:191'],
            'company_national_id' => ['nullable', 'string', 'max:20'],
            'representative_name' => ['nullable', 'string', 'max:191'],
            'representative_family' => ['nullable', 'string', 'max:191'],
            'representative_national_code' => ['nullable', 'string', 'regex:/^\d{10}$/'],
        ];

        // Legal (حقوقی) accounts must fill the company + representative
        // sections; individual (حقیقی) accounts must not be forced to.
        if (($this->input('account_type') ?? 'individual') === 'legal') {
            foreach (config('simpart.registration.legal_fields', []) as $field) {
                $rules[$field][0] = 'required';
            }
        }

        // Existence checks only once the location tables exist (orders
        // agent's 1100xx migrations); until then, integer validation only.
        if (Schema::hasTable('provinces')) {
            $rules['province_id'][] = 'exists:provinces,id';
        }
        if (Schema::hasTable('cities')) {
            $rules['city_id'][] = 'exists:cities,id';
        }

        if (config('simpart.captcha.enabled')) {
            $rules['captcha_key'] = ['required', 'string'];
            $rules['captcha_code'] = ['required', 'string'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        // City must belong to the chosen province (only checkable once the
        // location tables exist).
        if (! Schema::hasTable('provinces') || ! Schema::hasTable('cities')) {
            return;
        }

        $validator->after(function (Validator $validator): void {
            $provinceId = $this->input('province_id');
            $cityId = $this->input('city_id');
            if (! $provinceId || ! $cityId || $validator->errors()->has('province_id') || $validator->errors()->has('city_id')) {
                return;
            }

            $belongs = \Illuminate\Support\Facades\DB::table('cities')
                ->where('id', $cityId)
                ->where('province_id', $provinceId)
                ->exists();

            if (! $belongs) {
                $validator->errors()->add('city_id', 'شهر انتخاب‌شده متعلق به استان نیست.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام را وارد کنید.',
            'name.min' => 'نام باید حداقل ۳ کاراکتر باشد.',
            'family.required' => 'نام خانوادگی را وارد کنید.',
            'mobile.required' => 'شماره موبایل را وارد کنید.',
            'mobile.regex' => 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.',
            'national_code.regex' => 'کد ملی باید ۱۰ رقم باشد.',
            'email.email' => 'نشانی ایمیل معتبر نیست.',
            'province_id.integer' => 'استان معتبر نیست.',
            'province_id.exists' => 'استان معتبر نیست.',
            'city_id.integer' => 'شهر معتبر نیست.',
            'city_id.exists' => 'شهر معتبر نیست.',
            'account_type.in' => 'نوع حساب معتبر نیست.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'password.min' => 'رمز عبور باید حداقل ۶ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
            'terms.accepted' => 'پذیرش قوانین و شرایط الزامی است.',
            'company_name.required' => 'نام شرکت را وارد کنید.',
            'company_national_id.required' => 'شناسه ملی شرکت را وارد کنید.',
            'representative_name.required' => 'نام نماینده قانونی را وارد کنید.',
            'representative_family.required' => 'نام خانوادگی نماینده قانونی را وارد کنید.',
            'representative_national_code.required' => 'کد ملی نماینده قانونی را وارد کنید.',
            'representative_national_code.regex' => 'کد ملی نماینده قانونی باید ۱۰ رقم باشد.',
            'captcha_key.required' => 'کد امنیتی را وارد کنید.',
            'captcha_code.required' => 'کد امنیتی را وارد کنید.',
        ];
    }
}
