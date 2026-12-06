<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base request for the SimPart API: validation failures use the spec error
 * envelope with HTTP 400 (VALIDATION_ERROR) instead of Laravel's default
 * 422 shape.
 */
abstract class ApiFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): never
    {
        $errors = $validator->errors()->toArray();

        throw new HttpResponseException(response()->json([
            'ok' => false,
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'message' => (string) ($validator->errors()->first() ?? 'داده‌های ورودی معتبر نیست.'),
                'fields' => $errors,
            ],
        ], 400));
    }

    /**
     * Normalize Persian/Arabic digits to English digits (same as the
     * frontend `toEnDigits`), and strip spaces/dashes from a mobile number.
     */
    protected static function toEnDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        return $value;
    }

    protected static function cleanMobile(?string $value): ?string
    {
        $value = static::toEnDigits($value);

        return $value === null ? null : preg_replace('/[\s\-]/', '', $value);
    }
}
