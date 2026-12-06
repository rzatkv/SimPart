<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateAccessoryRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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
            'name' => ['sometimes', 'string', 'max:191'],
            'category_id' => ['sometimes', 'integer', Rule::exists('accessory_categories', 'id')],
            'brand' => ['nullable', 'string', 'max:191'],
            'price' => ['sometimes', 'integer', 'min:0'],
            'discount_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'stock.min' => 'موجودی نمی‌تواند منفی باشد.',
        ];
    }
}
