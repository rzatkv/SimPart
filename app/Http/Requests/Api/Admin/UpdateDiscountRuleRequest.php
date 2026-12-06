<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use App\Models\DiscountRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateDiscountRuleRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'string', 'max:32', 'alpha_dash', Rule::unique('discount_rules', 'code')->ignore($this->route('rule'))],
            'type' => ['sometimes', 'string', Rule::in(DiscountRule::TYPES)],
            'value' => ['sometimes', 'integer', 'min:0'],
            'applies_to' => ['sometimes', 'string', Rule::in(DiscountRule::APPLIES_TO)],
            'target_ids' => ['nullable', 'array'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $data = $validator->getData();
            $rule = $this->route('rule');
            $type = $data['type'] ?? $rule?->type;

            if ($type === 'percent'
                && isset($data['value']) && (int) $data['value'] > 100) {
                $validator->errors()->add('value', 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'این کد قبلاً استفاده شده است.',
            'code.alpha_dash' => 'کد فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'type.in' => 'نوع تخفیف معتبر نیست.',
            'value.min' => 'مقدار تخفیف نمی‌تواند منفی باشد.',
            'ends_at.after_or_equal' => 'تاریخ پایان نمی‌تواند قبل از تاریخ شروع باشد.',
            'applies_to.in' => 'دامنه اعمال تخفیف معتبر نیست.',
        ];
    }
}
