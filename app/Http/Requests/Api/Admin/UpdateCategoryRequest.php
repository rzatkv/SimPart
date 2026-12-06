<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends ApiFormRequest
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
            'key' => ['sometimes', 'string', 'max:32', 'alpha_dash', Rule::unique($this->table(), 'key')->ignore($this->route('category'))],
            'label' => ['sometimes', 'string', 'max:191'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.unique' => 'این کلید قبلاً استفاده شده است.',
            'key.alpha_dash' => 'کلید فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'sort_order.min' => 'ترتیب نمایش نمی‌تواند منفی باشد.',
        ];
    }
}
