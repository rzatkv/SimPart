<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\SimPack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimPackController extends BaseCatalogController
{
    public function index(Request $request): JsonResponse
    {
        $query = SimPack::query()->with(['operator', 'numbers'])->where('is_available', true);

        if ($request->filled('operator')) {
            $query->whereHas('operator', fn ($q) => $q->where('key', $request->query('operator')));
        }

        $this->applyPriceRange($query, $request);
        $this->applySort($query, $request);

        $page = $query->paginate($this->perPage($request))->appends($request->query());

        return $this->paginated($page, fn (SimPack $pack) => $this->transform($pack));
    }

    public function show(string $id): JsonResponse
    {
        $pack = SimPack::with(['operator', 'numbers'])->where('is_available', true)->find($id);

        if ($pack === null) {
            return $this->notFound('پک سیم‌کارت یافت نشد.');
        }

        return $this->ok($this->transform($pack));
    }

    private function transform(SimPack $pack): array
    {
        return [
            'id' => $pack->id,
            'title' => $pack->title,
            'operator' => $pack->operator->key,
            'operator_name' => $pack->operator->name,
            'price' => (int) $pack->price,
            'discount_pct' => (int) $pack->discount_pct,
            'original_price' => $pack->originalPrice(),
            'description' => $pack->description,
            'numbers' => $pack->numbers->pluck('number')->all(),
        ];
    }
}
