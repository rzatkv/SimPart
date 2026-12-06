<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use App\Models\Campaign;
use App\Services\OrderPricing;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCampaignRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:191', 'alpha_dash', Rule::unique('campaigns', 'slug')->ignore($this->route('campaign'))],
            'banner' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['sometimes', 'string', Rule::in(Campaign::DISCOUNT_TYPES)],
            'discount_value' => ['sometimes', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'target_group_id' => ['nullable', 'integer', Rule::exists('user_groups', 'id')],
            'applies_to' => ['sometimes', 'string', Rule::in(Campaign::APPLIES_TO)],
            'featured_product_ids' => ['nullable', 'array'],
            'featured_product_ids.*.kind' => ['required', 'string', Rule::in(OrderPricing::KINDS)],
            'featured_product_ids.*.id' => ['required'],
            'status' => ['sometimes', 'string', Rule::in(Campaign::STATUSES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $data = $validator->getData();
            $campaign = $this->route('campaign');
            $type = $data['discount_type'] ?? $campaign?->discount_type;

            if ($type === 'percent'
                && isset($data['discount_value']) && (int) $data['discount_value'] > 100) {
                $validator->errors()->add('discount_value', 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'این نامک قبلاً استفاده شده است.',
            'slug.alpha_dash' => 'نامک فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'discount_type.in' => 'نوع تخفیف معتبر نیست.',
            'discount_value.min' => 'مقدار تخفیف نمی‌تواند منفی باشد.',
            'ends_at.after_or_equal' => 'تاریخ پایان نمی‌تواند قبل از تاریخ شروع باشد.',
            'target_group_id.exists' => 'گروه کاربری انتخاب‌شده وجود ندارد.',
            'applies_to.in' => 'دامنه اعمال تخفیف معتبر نیست.',
            'featured_product_ids.*.kind.in' => 'نوع کالا معتبر نیست.',
            'status.in' => 'وضعیت کمپین معتبر نیست.',
        ];
    }
}
