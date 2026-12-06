<?php

namespace Database\Seeders;

use App\Models\Accessory;
use App\Models\AccessoryCategory;
use App\Models\Category;
use App\Models\Domain;
use App\Models\Landline;
use App\Models\Operator;
use App\Models\Phone;
use App\Models\Prefix;
use App\Models\Sim;
use App\Models\SimPack;
use App\Models\SimPackNumber;
use Illuminate\Database\Seeder;

/**
 * Seeds the catalog tables from docs/SEED_DATA.json (verbatim extraction
 * from the frontend's src/data/store.js + cart.js). The JSON file is loaded
 * at runtime — data is NOT pasted into this PHP file.
 *
 * Idempotent: re-running updates existing rows instead of duplicating them.
 *
 * Stock placeholders (Reza confirms real stock later):
 *   phones 10, accessories 10, SIM packs 5.
 *
 * Sellers are NOT seeded here — per Reza's 2026-12-05 19:43 correction,
 * SimPart does not take ads/listings; the panel is buyer-only. The frontend
 * keeps its static demo data for the showcase; the backend serves no sellers.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('docs/SEED_DATA.json');
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        // Operators + prefixes (7 operators, 34 prefixes).
        foreach ($data['operators'] as $index => $operator) {
            $record = Operator::updateOrCreate(
                ['key' => $operator['key']],
                [
                    'name' => $operator['name'],
                    'color' => $operator['color'],
                    'tagline' => $operator['tagline'] ?? null,
                    'sort_order' => $index,
                ]
            );

            foreach ($operator['prefixes'] as $prefix) {
                Prefix::updateOrCreate(
                    ['operator_id' => $record->id, 'prefix' => $prefix],
                    []
                );
            }
        }

        // Shop category chips (10).
        foreach ($data['categories'] as $index => $category) {
            Category::updateOrCreate(
                ['key' => $category['key']],
                ['label' => $category['label'], 'sort_order' => $index]
            );
        }

        // SIMs — ids 1–40 preserved exactly (frontend cart keys depend on them).
        $operatorIds = Operator::pluck('id', 'key');
        foreach ($data['products'] as $product) {
            Sim::updateOrCreate(
                ['id' => $product['id']],
                [
                    'operator_id' => $operatorIds[$product['operator']],
                    'number' => $product['number'],
                    'number_digits' => preg_replace('/\D/', '', $product['number']),
                    'type' => $product['type'],
                    'price' => $product['price'],
                    'discount_pct' => $product['discountPct'] ?? 0,
                    'is_top' => (bool) ($product['top'] ?? false),
                    'is_best' => (bool) ($product['best'] ?? false),
                    'is_round' => (bool) ($product['round'] ?? false),
                    // Ids 1–12 have no status in the frontend — keep NULL.
                    'status' => $product['status'] ?? null,
                    // Ids 1–12 default to نقد (spec).
                    'condition' => $product['condition'] ?? 'نقد',
                    'is_available' => true,
                ]
            );
        }

        // Phones (8) — stock 10 is a PLACEHOLDER, Reza confirms real stock later.
        foreach ($data['phones'] as $phone) {
            Phone::updateOrCreate(
                ['id' => $phone['id']],
                [
                    'brand' => $phone['brand'],
                    'model' => $phone['model'],
                    'ram' => $phone['ram'] ?? null,
                    'storage' => $phone['storage'] ?? null,
                    'price' => $phone['price'],
                    'discount_pct' => $phone['discountPct'] ?? 0,
                    'stock' => 10,
                    'is_available' => true,
                ]
            );
        }

        // Accessory categories (7) + accessories (12, stock 10 placeholder).
        $accessoryCategoryIds = [];
        foreach ($data['accessory_categories'] as $index => $category) {
            $record = AccessoryCategory::updateOrCreate(
                ['key' => $category['key']],
                ['label' => $category['label'], 'sort_order' => $index]
            );
            $accessoryCategoryIds[$category['key']] = $record->id;
        }

        foreach ($data['accessories'] as $accessory) {
            Accessory::updateOrCreate(
                ['id' => $accessory['id']],
                [
                    'name' => $accessory['name'],
                    'category_id' => $accessoryCategoryIds[$accessory['category']],
                    'brand' => $accessory['brand'] ?? null,
                    'price' => $accessory['price'],
                    'discount_pct' => $accessory['discountPct'] ?? 0,
                    'description' => $accessory['desc'] ?? null,
                    'stock' => 10,
                    'is_available' => true,
                ]
            );
        }

        // Landlines (8) + domains (8).
        foreach ($data['landlines'] as $landline) {
            Landline::updateOrCreate(
                ['id' => $landline['id']],
                [
                    'number' => $landline['number'],
                    'city' => $landline['city'],
                    'price' => $landline['price'],
                    'status' => $landline['status'],
                    'is_available' => true,
                ]
            );
        }

        foreach ($data['domains'] as $domain) {
            Domain::updateOrCreate(
                ['id' => $domain['id']],
                [
                    'name' => $domain['name'],
                    'price' => $domain['price'],
                    'status' => $domain['status'],
                    'is_available' => true,
                ]
            );
        }

        // SIM packs (6, stock 5 placeholder) + their numbers (4 each).
        foreach ($data['sim_packs'] as $pack) {
            SimPack::updateOrCreate(
                ['id' => $pack['id']],
                [
                    'title' => $pack['title'],
                    'operator_id' => $operatorIds[$pack['operator']],
                    'price' => $pack['price'],
                    'discount_pct' => $pack['discountPct'] ?? 0,
                    'description' => $pack['desc'] ?? null,
                    'stock' => 5,
                    'is_available' => true,
                ]
            );

            SimPackNumber::where('sim_pack_id', $pack['id'])->delete();
            foreach ($pack['numbers'] as $index => $number) {
                SimPackNumber::create([
                    'sim_pack_id' => $pack['id'],
                    'number' => $number,
                    'sort_order' => $index,
                ]);
            }
        }
    }
}
