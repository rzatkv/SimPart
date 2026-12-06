<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;

class UpdateSettingsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shipping_fee' => ['sometimes', 'integer', 'min:0'],
            'free_shipping_min' => ['sometimes', 'integer', 'min:0'],
            'site_name' => ['sometimes', 'string', 'max:191'],
            'currency' => ['sometimes', 'string', 'max:32'],
            'support_mobile' => ['nullable', 'string', 'max:32'],
            'sim_stats_available' => ['sometimes', 'integer', 'min:0'],
            'sim_stats_advertised' => ['sometimes', 'integer', 'min:0'],
            'settings' => ['sometimes', 'array'],
            'settings.*' => ['nullable'],
            'promo_codes' => ['sometimes', 'array'],
            'promo_codes.*.code' => ['required', 'string', 'max:32'],
            'promo_codes.*.percent' => ['required', 'integer', 'min:1', 'max:100'],
            'promo_codes.*.is_active' => ['sometimes', 'boolean'],
            'promo_codes.*.max_uses' => ['nullable', 'integer', 'min:0'],
            'promo_codes.*.starts_at' => ['nullable', 'date'],
            'promo_codes.*.ends_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'shipping_fee.integer' => 'هزینه ارسال معتبر نیست.',
            'shipping_fee.min' => 'هزینه ارسال نمی‌تواند منفی باشد.',
            'free_shipping_min.integer' => 'حداقل مبلغ ارسال رایگان معتبر نیست.',
            'free_shipping_min.min' => 'حداقل مبلغ ارسال رایگان نمی‌تواند منفی باشد.',
            'promo_codes.*.code.required' => 'کد تخفیف را وارد کنید.',
            'promo_codes.*.percent.required' => 'درصد تخفیف را وارد کنید.',
            'promo_codes.*.percent.min' => 'درصد تخفیف حداقل ۱ است.',
            'promo_codes.*.percent.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
        ];
    }
}
