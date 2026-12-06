<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Category create/update. The target table is chosen by the ?kind=
 * query param: 'shop' (default) → categories, 'accessory' →
 * accessory_categories. Uniqueness of `key` is checked against that
 * table, so the request resolves the table the same way the
 * controller does.
 */
class StoreCategoryRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function table(): string
    {
        return $this->query('kind') === 'accessory' ? 'accessory_categories' : 'categories';
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:32', 'alpha_dash', Rule::unique($this->table(), 'key')],
            'label' => ['required', 'string', 'max:191'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.required' => 'کلید دسته‌بندی را وارد کنید.',
            'key.unique' => 'این کلید قبلاً استفاده شده است.',
            'key.alpha_dash' => 'کلید فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'label.required' => 'برچسب دسته‌بندی را وارد کنید.',
            'sort_order.min' => 'ترتیب نمایش نمی‌تواند منفی باشد.',
        ];
    }
}
