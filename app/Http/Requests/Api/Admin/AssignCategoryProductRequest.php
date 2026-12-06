<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use App\Services\OrderPricing;
use Illuminate\Validation\Rule;

/**
 * POST /categories/{category}/assign — {kind, product_id}.
 * `kind` is the PRODUCT kind (sim/phone/accessory/...); the target
 * category table is chosen by the ?kind= query param on the URL
 * ('shop' default → categories, 'accessory' → accessory_categories).
 */
class AssignCategoryProductRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(OrderPricing::KINDS)],
            'product_id' => ['required', 'max:32'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'kind.required' => 'نوع کالا را مشخص کنید.',
            'kind.in' => 'نوع کالا معتبر نیست.',
            'product_id.required' => 'کالا را مشخص کنید.',
        ];
    }
}
