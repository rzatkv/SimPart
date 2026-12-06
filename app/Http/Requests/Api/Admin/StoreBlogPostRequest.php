<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;

class StoreBlogPostRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:blog_posts,id'],
            'slug' => ['required', 'string', 'max:191', 'alpha_dash', 'unique:blog_posts,slug'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:191'],
            'date_fa' => ['required', 'string', 'max:32'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'array'],
            'body.*' => ['required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => 'شناسه مقاله را وارد کنید.',
            'id.alpha_dash' => 'شناسه فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'id.unique' => 'مقاله‌ای با این شناسه قبلاً ثبت شده است.',
            'slug.required' => 'نشانی (slug) مقاله را وارد کنید.',
            'slug.alpha_dash' => 'نشانی فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'slug.unique' => 'مقاله‌ای با این نشانی قبلاً ثبت شده است.',
            'title.required' => 'عنوان مقاله را وارد کنید.',
            'category.required' => 'دسته‌بندی مقاله را وارد کنید.',
            'date_fa.required' => 'تاریخ مقاله را وارد کنید.',
            'body.required' => 'متن مقاله را وارد کنید.',
        ];
    }
}
