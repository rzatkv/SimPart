<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreSlideRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'badge' => ['nullable', 'string', 'max:191'],
            'title' => ['required', 'string', 'max:255'],
            'text' => ['nullable', 'string', 'max:1000'],
            'cta' => ['nullable', 'string', 'max:191'],
            'category' => ['nullable', 'string', 'max:32'],
            'media_type' => ['sometimes', 'string', Rule::in(['video', 'photo'])],
            'media_path' => ['nullable', 'string', 'max:500'],
            'poster_path' => ['nullable', 'string', 'max:500'],
            'alt' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان اسلاید را وارد کنید.',
            'media_type.in' => 'نوع رسانه معتبر نیست.',
            'sort_order.min' => 'ترتیب نمایش نمی‌تواند منفی باشد.',
        ];
    }
}
