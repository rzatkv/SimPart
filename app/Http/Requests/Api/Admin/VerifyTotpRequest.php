<?php

namespace App\Http\Requests\Api\Admin;

use App\Http\Requests\Api\Auth\ApiFormRequest;
use App\Services\TotpService;

class VerifyTotpRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => TotpService::normalizeCode($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'کد ۶ رقمی را وارد کنید.',
            'code.size' => 'کد باید ۶ رقم باشد.',
            'code.regex' => 'کد باید ۶ رقم باشد.',
        ];
    }
}
