<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Admin password rule: minimum 10 characters, must contain both letters
 * and digits. Wired into the admin change-password flow by the
 * coordinator at integration (BE-AUTH owns AdminChangePasswordRequest).
 */
class AdminPasswordRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || mb_strlen($value) < 10) {
            $fail('رمز عبور باید حداقل ۱۰ کاراکتر باشد.');

            return;
        }

        if (! preg_match('/[A-Za-z]/', $value) || ! preg_match('/\d/', $value)) {
            $fail('رمز عبور باید شامل حروف و اعداد باشد.');
        }
    }
}
