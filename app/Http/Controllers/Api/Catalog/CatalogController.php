<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Category;
use App\Models\Phone;
use App\Models\Sim;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogController extends BaseCatalogController
{
    public function categories(): JsonResponse
    {
        $categories = Category::orderBy('sort_order')
            ->get()
            ->map(fn (Category $category) => [
                'key' => $category->key,
                'label' => $category->label,
            ]);

        return $this->ok($categories);
    }

    public function home(): JsonResponse
    {
        return $this->ok([
            'slides' => $this->slides(),
            'stats' => $this->stats(),
            'services' => $this->seedData()['services'] ?? [],
            'top_sims' => Sim::with('operator')
                ->where('is_available', true)->where('is_top', true)
                ->orderBy('id')->limit(4)->get()
                ->map(fn (Sim $sim) => SimController::transform($sim))->all(),
            'best_sims' => Sim::with('operator')
                ->where('is_available', true)->where('is_best', true)
                ->orderBy('id')->limit(4)->get()
                ->map(fn (Sim $sim) => SimController::transform($sim))->all(),
            'top_phones' => Phone::where('is_available', true)
                ->orderByDesc('price')->limit(4)->get()
                ->map(fn (Phone $phone) => PhoneController::transform($phone))->all(),
        ]);
    }

    /**
     * Slides come from the `slides` table when it exists and has active rows
     * (content agent's table — media are files under storage/app/public/slides).
     * Until then, fall back to SEED_DATA.json; media_url/poster_url are null
     * because no slide media files exist yet.
     */
    private function slides(): array
    {
        if (Schema::hasTable('slides')) {
            $rows = DB::table('slides')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(fn ($slide) => [
                    'badge' => $slide->badge,
                    'title' => $slide->title,
                    'text' => $slide->text,
                    'cta' => $slide->cta,
                    'category' => $slide->category,
                    'media' => $slide->media_type,
                    'media_url' => $slide->media_path ? '/storage/'.$slide->media_path : null,
                    'poster_url' => $slide->poster_path ? '/storage/'.$slide->poster_path : null,
                    'alt' => $slide->alt,
                ])->all();
            }
        }

        return array_map(fn (array $slide) => [
            'badge' => $slide['badge'] ?? null,
            'title' => $slide['title'],
            'text' => $slide['text'] ?? null,
            'cta' => $slide['cta'] ?? null,
            'category' => $slide['category'] ?? null,
            'media' => $slide['media'],
            'media_url' => null,
            'poster_url' => null,
            'alt' => $slide['alt'] ?? null,
        ], $this->seedData()['slides'] ?? []);
    }

    /**
     * Stats come from the `settings` table when it has the keys, else from
     * SEED_DATA.json (12840 available / 96400 advertised).
     */
    private function stats(): array
    {
        $seed = $this->seedData()['sim_stats'] ?? ['available' => 0, 'advertised' => 0];

        if (Schema::hasTable('settings')) {
            $settings = DB::table('settings')
                ->whereIn('key', ['sim_stats_available', 'sim_stats_advertised'])
                ->pluck('value', 'key');

            return [
                'available' => (int) ($settings['sim_stats_available'] ?? $seed['available']),
                'advertised' => (int) ($settings['sim_stats_advertised'] ?? $seed['advertised']),
            ];
        }

        return [
            'available' => (int) $seed['available'],
            'advertised' => (int) $seed['advertised'],
        ];
    }

    private function seedData(): array
    {
        static $data = null;

        if ($data === null) {
            $data = json_decode(
                file_get_contents(base_path('docs/SEED_DATA.json')),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        return $data;
    }
}
