<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use App\Models\LandingPage;
use Illuminate\Validation\Rule;

class UpdateLandingPageRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'slug' => ['sometimes', 'string', 'max:191', 'alpha_dash', Rule::unique('landing_pages', 'slug')->ignore($this->route('page'))],
            'title' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'string', Rule::in(LandingPage::STATUSES)],
            'blocks' => ['nullable', 'array'],
            'blocks.*' => ['array'],
            'blocks.*.type' => ['required', 'string', Rule::in(LandingPage::BLOCK_TYPES)],
            'blocks.*.props' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'این نامک قبلاً استفاده شده است.',
            'slug.alpha_dash' => 'نامک فقط می‌تواند شامل حروف، عدد، خط تیره و زیرخط باشد.',
            'status.in' => 'وضعیت صفحه معتبر نیست.',
            'blocks.array' => 'بلوک‌ها باید یک آرایه باشند.',
            'blocks.*.type.required' => 'نوع هر بلوک را مشخص کنید.',
            'blocks.*.type.in' => 'نوع بلوک معتبر نیست.',
            'blocks.*.props.array' => 'ویژگی‌های بلوک باید یک آرایه باشند.',
        ];
    }
}
