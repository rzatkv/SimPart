<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreSimPackRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Accepts either operator_id or the operator key (`operator`, e.g. mci). */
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
            'id' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:sim_packs,id'],
            'title' => ['required', 'string', 'max:255'],
            'operator_id' => ['required', 'integer', Rule::exists('operators', 'id')],
            'price' => ['required', 'integer', 'min:0'],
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
            'id.required' => 'شناسه پک را وارد کنید.',
            'id.alpha_dash' => 'شناسه فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'id.unique' => 'پکی با این شناسه قبلاً ثبت شده است.',
            'title.required' => 'عنوان پک را وارد کنید.',
            'operator_id.required' => 'اپراتور را انتخاب کنید.',
            'operator_id.exists' => 'اپراتور انتخاب‌شده معتبر نیست.',
            'price.required' => 'قیمت را وارد کنید.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'stock.min' => 'موجودی نمی‌تواند منفی باشد.',
        ];
    }
}
