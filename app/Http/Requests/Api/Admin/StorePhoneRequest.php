<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;

class StorePhoneRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:phones,id'],
            'brand' => ['required', 'string', 'max:191'],
            'model' => ['required', 'string', 'max:191'],
            'ram' => ['nullable', 'string', 'max:64'],
            'storage' => ['nullable', 'string', 'max:64'],
            'price' => ['required', 'integer', 'min:0'],
            'discount_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'شناسه گوشی را وارد کنید.',
            'id.alpha_dash' => 'شناسه گوشی فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'id.unique' => 'گوشی با این شناسه قبلاً ثبت شده است.',
            'brand.required' => 'برند گوشی را وارد کنید.',
            'model.required' => 'مدل گوشی را وارد کنید.',
            'price.required' => 'قیمت را وارد کنید.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'stock.min' => 'موجودی نمی‌تواند منفی باشد.',
        ];
    }
}
