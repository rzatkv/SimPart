<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateSimPackRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->all();

        if (empty($data['operator_id']) && ! empty($data['operator'])) {
            $data['operator_id'] = \App\Models\Operator::where('key', $data['operator'])->value('id');
        }

        $this->replace($data);
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'operator_id' => ['sometimes', 'integer', Rule::exists('operators', 'id')],
            'price' => ['sometimes', 'integer', 'min:0'],
            'discount_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
            'numbers' => ['sometimes', 'array'],
            'numbers.*' => ['required', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'operator_id.exists' => 'اپراتور انتخاب‌شده معتبر نیست.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'stock.min' => 'موجودی نمی‌تواند منفی باشد.',
        ];
    }
}
