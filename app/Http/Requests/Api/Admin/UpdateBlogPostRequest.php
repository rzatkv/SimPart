<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateBlogPostRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $postId = $this->route('post')?->id ?? $this->route('post');

        return [
            'slug' => ['sometimes', 'string', 'max:191', 'alpha_dash', Rule::unique('blog_posts', 'slug')->ignore($postId, 'id')],
            'title' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:191'],
            'date_fa' => ['sometimes', 'string', 'max:32'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['sometimes', 'array'],
            'body.*' => ['required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.alpha_dash' => 'نشانی فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'slug.unique' => 'مقاله‌ای با این نشانی قبلاً ثبت شده است.',
            'body.required' => 'متن مقاله را وارد کنید.',
        ];
    }
}
