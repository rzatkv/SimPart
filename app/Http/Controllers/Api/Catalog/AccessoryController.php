<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Accessory;
use App\Models\AccessoryCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccessoryController extends BaseCatalogController
{
    public function categories(): JsonResponse
    {
        $categories = AccessoryCategory::orderBy('sort_order')
            ->get()
            ->map(fn (AccessoryCategory $category) => [
                'key' => $category->key,
                'label' => $category->label,
            ]);

        return $this->ok($categories);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Accessory::query()->with('category')->where('is_available', true);

        if ($request->filled('category')) {
            $category = AccessoryCategory::where('key', $request->query('category'))->first();
            $query->where('category_id', $category?->id ?? -1);
        }

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('brand', 'like', '%'.$q.'%'));
        }

        $this->applyPriceRange($query, $request);
        $this->applySort($query, $request);

        $page = $query->paginate($this->perPage($request))->appends($request->query());

        return $this->paginated($page, fn (Accessory $accessory) => $this->transform($accessory));
    }

    public function show(string $id): JsonResponse
    {
        $accessory = Accessory::with('category')->where('is_available', true)->find($id);

        if ($accessory === null) {
            return $this->notFound('لوازم جانبی یافت نشد.');
        }

        return $this->ok($this->transform($accessory));
    }

    private function transform(Accessory $accessory): array
    {
        return [
            'id' => $accessory->id,
            'name' => $accessory->name,
            'category' => $accessory->category->key,
            'category_label' => $accessory->category->label,
            'brand' => $accessory->brand,
            'price' => (int) $accessory->price,
            'discount_pct' => (int) $accessory->discount_pct,
            'original_price' => $accessory->originalPrice(),
            'description' => $accessory->description,
        ];
    }
}
