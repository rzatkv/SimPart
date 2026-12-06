<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Controllers\Api\Admin\AdminBaseController;
use App\Http\Requests\Api\Auth\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(AdminBaseController::ORDER_STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'وضعیت سفارش را انتخاب کنید.',
            'status.in' => 'وضعیت سفارش معتبر نیست.',
        ];
    }
}
