<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateSimRequest extends ApiFormRequest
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

        if (empty($data['number_digits']) && ! empty($data['number'])) {
            $data['number_digits'] = preg_replace('/\D/', '', static::toEnDigits((string) $data['number']));
        }

        $this->replace($data);
    }

    public function rules(): array
    {
        $simId = $this->route('sim')?->id ?? $this->route('sim');

        return [
            'operator_id' => ['sometimes', 'integer', Rule::exists('operators', 'id')],
            'number' => ['sometimes', 'string', 'max:20'],
            'number_digits' => ['sometimes', 'string', 'regex:/^09\d{9}$/', Rule::unique('sims', 'number_digits')->ignore($simId)],
            'type' => ['sometimes', 'string', Rule::in(['permanent', 'credit'])],
            'price' => ['sometimes', 'integer', 'min:0'],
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
            'operator_id.exists' => 'اپراتور انتخاب‌شده معتبر نیست.',
            'number_digits.regex' => 'شماره سیم‌کارت باید ۱۱ رقم باشد و با 09 شروع شود.',
            'number_digits.unique' => 'این شماره سیم‌کارت قبلاً ثبت شده است.',
            'type.in' => 'نوع سیم‌کارت معتبر نیست.',
            'price.integer' => 'قیمت معتبر نیست.',
            'price.min' => 'قیمت نمی‌تواند منفی باشد.',
            'discount_pct.min' => 'درصد تخفیف نمی‌تواند منفی باشد.',
            'discount_pct.max' => 'درصد تخفیف حداکثر ۱۰۰ است.',
            'status.in' => 'وضعیت سیم‌کارت معتبر نیست.',
            'condition.in' => 'شرایط فروش معتبر نیست.',
        ];
    }
}
