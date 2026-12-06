<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreSimRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Accepts either operator_id or the operator key (`operator`, e.g.
     * mci); number_digits is derived from `number` when not given.
     */
    protected function prepareForValidation(): void
    {
        $data = $this->all();

        if (empty($data['operator_id']) && ! empty($data['operator'])) {
            $data['operator_id'] = \App\Models\Operator::where('key', $data['operator'])->value('id');
        }

        if (empty($data['number_digits']) && ! empty($data['number'])) {
            $data['number_digits'] = preg_replace('/\D/', '', static::toEnDigits((string) $data['number']));
        }

        $this->replace($data);
    }

    public function rules(): array
    {
        return [
            'operator_id' => ['required', 'integer', Rule::exists('operators', 'id')],
            'number' => ['required', 'string', 'max:20'],
            'number_digits' => ['required', 'string', 'regex:/^09\d{9}$/', 'unique:sims,number_digits'],
            'type' => ['required', 'string', Rule::in(['permanent', 'credit'])],
            'price' => ['required', 'integer', 'min:0'],
            'discount_pct' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'is_top' => ['sometimes', 'boolean'],
            'is_best' => ['sometimes', 'boolean'],
            'is_round' => ['sometimes', 'boolean'],
            'status' => ['nullable', 'string', Rule::in(['صفر', 'کارکرده', 'در حد صفر'])],
            'condition' => ['sometimes', 'string', Rule::in(['نقد', 'نقد و اقساط'])],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'operator_id.required' => 'اپراتور را انتخاب کنید.',
            'operator_id.exists' => 'اپراتور انتخاب‌شده معتبر نیست.',
            'number.required' => 'شماره سیم‌کارت را وارد کنید.',
            'number_digits.required' => 'شماره سیم‌کارت معتبر نیست.',
            'number_digits.regex' => 'شماره سیم‌کارت باید ۱۱ رقم باشد و با 09 شروع شود.',
            'number_digits.unique' => 'این شماره سیم‌کارت قبلاً ثبت شده است.',
            'type.required' => 'نوع سیم‌کارت را انتخاب کنید.',
            'type.in' => 'نوع سیم‌کارت معتبر نیست.',
            'price.required' => 'قیمت را وارد کنید.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'status.in' => 'وضعیت سیم‌کارت معتبر نیست.',
            'condition.in' => 'شرایط فروش معتبر نیست.',
        ];
    }
}
