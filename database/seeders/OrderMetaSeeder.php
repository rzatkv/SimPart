<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\DeliverySlot;
use App\Models\PromoCode;
use App\Models\Province;
use Illuminate\Database\Seeder;

/**
 * Order meta data from docs/SEED_DATA.json: provinces + cities (10 / 39),
 * delivery slots (5), promo codes (SIMPART10 10%, WELCOME5 5%).
 *
 * Idempotent: re-running updates instead of duplicating.
 *
 * Shipping settings (shipping_fee / free_shipping_min / currency) are NOT
 * seeded here — ContentSeeder owns the settings table keys already.
 */
class OrderMetaSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(base_path('docs/SEED_DATA.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        foreach ($data['provinces'] as $index => $provinceData) {
            $province = Province::updateOrCreate(
                ['name' => $provinceData['name']],
                ['sort_order' => $index]
            );

            foreach ($provinceData['cities'] as $cityIndex => $cityName) {
                City::updateOrCreate(
                    ['province_id' => $province->id, 'name' => $cityName],
                    ['sort_order' => $cityIndex]
                );
            }
        }

        foreach ($data['delivery_slots'] as $index => $label) {
            DeliverySlot::updateOrCreate(
                ['label' => $label],
                ['is_active' => true, 'sort_order' => $index]
            );
        }

        foreach ($data['promo_codes'] as $promoData) {
            PromoCode::updateOrCreate(
                ['code' => strtoupper($promoData['code'])],
                [
                    'percent' => (int) $promoData['percent'],
                    'is_active' => true,
                    'starts_at' => null,
                    'ends_at' => null,
                    'max_uses' => null,
                ]
            );
        }
    }
}
