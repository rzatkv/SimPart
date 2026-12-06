<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreAccessoryRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Accepts either category_id or the category key (`category`, e.g. case). */
    protected function prepareForValidation(): void
    {
        $data = $this->all();

        if (empty($data['category_id']) && ! empty($data['category'])) {
            $data['category_id'] = \App\Models\AccessoryCategory::where('key', $data['category'])->value('id');
        }

        $this->replace($data);
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:accessories,id'],
            'name' => ['required', 'string', 'max:191'],
            'category_id' => ['required', 'integer', Rule::exists('accessory_categories', 'id')],
            'brand' => ['nullable', 'string', 'max:191'],
            'price' => ['required', 'integer', 'min:0'],
            'discount_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'شناسه لوازم جانبی را وارد کنید.',
            'id.alpha_dash' => 'شناسه فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'id.unique' => 'کالایی با این شناسه قبلاً ثبت شده است.',
            'name.required' => 'نام کالا را وارد کنید.',
            'category_id.required' => 'دسته‌بندی را انتخاب کنید.',
            'category_id.exists' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',
            'price.required' => 'قیمت را وارد کنید.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'stock.min' => 'موجودی نمی‌تواند منفی باشد.',
        ];
    }
}
