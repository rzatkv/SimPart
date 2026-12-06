<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateDashboardLayoutRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'widgets' => ['required', 'array'],
            'widgets.*.id' => ['required', 'string', 'max:64'],
            'widgets.*.visible' => ['required', 'boolean'],
            'widgets.*.size' => ['required', 'string', Rule::in(['S', 'M', 'L'])],
        ];
    }

    public function messages(): array
    {
        return [
            'widgets.required' => 'لیست ویجت‌ها را ارسال کنید.',
            'widgets.array' => 'لیست ویجت‌ها معتبر نیست.',
            'widgets.*.id.required' => 'شناسه هر ویجت الزامی است.',
            'widgets.*.visible.required' => 'وضعیت نمایش هر ویجت الزامی است.',
            'widgets.*.visible.boolean' => 'وضعیت نمایش ویجت باید درست یا نادرست باشد.',
            'widgets.*.size.required' => 'اندازه هر ویجت الزامی است.',
            'widgets.*.size.in' => 'اندازه ویجت باید یکی از S یا M یا L باشد.',
        ];
    }
}
