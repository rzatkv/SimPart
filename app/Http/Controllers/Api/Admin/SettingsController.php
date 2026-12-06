<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\UpdateSettingsRequest;
use App\Models\PromoCode;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

/**
 * Admin settings: full settings map + promo codes.
 * Read: admin,manager. Write: admin only (route).
 *
 * Settings are stored as strings in the settings table (SCHEMA.md §24);
 * the known numeric keys are cast back to int on read.
 */
class SettingsController extends AdminBaseController
{
    /** Keys whose values are integers. */
    public const INT_KEYS = ['shipping_fee', 'free_shipping_min', 'sim_stats_available', 'sim_stats_advertised'];

    /** Flat top-level keys accepted by PATCH /settings. */
    public const FLAT_KEYS = [
        'shipping_fee', 'free_shipping_min', 'site_name', 'currency',
        'support_mobile', 'sim_stats_available', 'sim_stats_advertised',
    ];

    // ------------------------------------------------------------------
    // GET /settings — all settings + promo codes
    // ------------------------------------------------------------------

    public function index(): JsonResponse
    {
        return $this->ok($this->payload());
    }

    // ------------------------------------------------------------------
    // PATCH /settings — update keys (+ promo code upserts by code)
    // ------------------------------------------------------------------

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $data = $request->validated();

        foreach (self::FLAT_KEYS as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) $data[$key]]);
            }
        }

        // support_mobile is nullable by design (clears the value).
        if (array_key_exists('support_mobile', $data) && $data['support_mobile'] === null) {
            Setting::updateOrCreate(['key' => 'support_mobile'], ['value' => null]);
        }

        foreach ($data['settings'] ?? [] as $key => $value) {
            Setting::updateOrCreate(['key' => (string) $key], ['value' => $value === null ? null : (string) $value]);
        }

        foreach ($data['promo_codes'] ?? [] as $promo) {
            PromoCode::updateOrCreate(
                ['code' => strtoupper(trim($promo['code']))],
                [
                    'percent' => (int) $promo['percent'],
                    'is_active' => (bool) ($promo['is_active'] ?? true),
                    'max_uses' => $promo['max_uses'] ?? null,
                    'starts_at' => $promo['starts_at'] ?? null,
                    'ends_at' => $promo['ends_at'] ?? null,
                ]
            );
        }

        return $this->ok($this->payload());
    }

    private function payload(): array
    {
        $settings = [];
        foreach (Setting::query()->orderBy('key')->get() as $setting) {
            $settings[$setting->key] = in_array($setting->key, self::INT_KEYS, true)
                ? (int) $setting->value
                : $setting->value;
        }

        $promoCodes = PromoCode::query()->orderBy('code')->get()->map(fn (PromoCode $promo) => [
            'id' => $promo->id,
            'code' => $promo->code,
            'percent' => (int) $promo->percent,
            'is_active' => (bool) $promo->is_active,
            'starts_at' => $promo->starts_at?->toIso8601String(),
            'ends_at' => $promo->ends_at?->toIso8601String(),
            'max_uses' => $promo->max_uses !== null ? (int) $promo->max_uses : null,
            'used_count' => (int) $promo->used_count,
        ])->all();

        return ['settings' => $settings, 'promo_codes' => $promoCodes];
    }
}
