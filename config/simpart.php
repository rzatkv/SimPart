<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SimPart registration settings
    |--------------------------------------------------------------------------
    |
    | Registration fields follow rond.ir (inspected 2026-12-05). Every field
    | requirement is configurable here so a field can be made required or
    | optional without a code change. `account_type` selects the individual
    | (حقیقی) or legal (حقوقی) form; the legal form's extra fields are listed
    | under `legal_fields` and are required only when account_type=legal.
    |
    | NOTE: the exact حقوقی (legal) field names were NOT recorded during the
    | rond.ir panel inspection — company_name / company_national_id /
    | representative_* are our best-guess names. Confirm them against rond.ir
    | and rename here + in the migration if they differ.
    |
    */

    'account_types' => ['individual', 'legal'],

    // Minimum password length (matches the frontend: 6).
    'password_min_length' => 6,

    // Iranian mobile: 11 digits, starts with 09 (after digit normalization).
    'mobile_pattern' => '/^09\d{9}$/',

    'registration' => [
        'fields' => [
            // name + family are separate fields on rond.ir (حقیقی form).
            'name' => ['required' => true],
            'family' => ['required' => true],
            'mobile' => ['required' => true],
            // Optional on rond.ir.
            'national_code' => ['required' => false],
            'email' => ['required' => false],
            // Cascading province -> city. Optional for now: the provinces /
            // cities tables do not exist yet (orders agent's 1100xx
            // migrations); flip to true once the location data is seeded.
            'province_id' => ['required' => false],
            'city_id' => ['required' => false],
            'password' => ['required' => true],
            // Terms acceptance is always required (rond.ir checkbox).
            'terms' => ['required' => true],
            'account_type' => ['required' => false],
        ],

        // Required only when account_type=legal.
        'legal_fields' => [
            'company_name',
            'company_national_id',
            'representative_name',
            'representative_family',
            'representative_national_code',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Captcha
    |--------------------------------------------------------------------------
    |
    | rond.ir login/register use a 5-digit image captcha (no OTP). When
    | enabled, register/login require `captcha_key` + `captcha_code`; the
    | code is stored in cache for `ttl_seconds` under `captcha:{key}`.
    | Disabled by default until the frontend wires the image in.
    |
    */
    'captcha' => [
        'enabled' => env('SIMPART_CAPTCHA_ENABLED', false),
        'length' => 5,
        'ttl_seconds' => 300,
    ],

    // Login brute-force protection: 5 failed attempts / minute per IP+mobile.
    'login_rate_limit' => [
        'max_attempts' => 5,
        'decay_minutes' => 1,
    ],
];
