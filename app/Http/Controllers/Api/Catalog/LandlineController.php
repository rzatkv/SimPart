<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Landline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LandlineController extends BaseCatalogController
{
    public function index(Request $request): JsonResponse
    {
        $query = Landline::query()->where('is_available', true);

        if ($request->filled('city')) {
            $query->where('city', $request->query('city'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $this->applyPriceRange($query, $request);

        if ($request->query('sort') === 'city') {
            // City name (fa-sorted) then price, most expensive first.
            $query->orderBy('city')->orderByDesc('price');
        } else {
            $this->applySort($query, $request);
        }

        $page = $query->paginate($this->perPage($request))->appends($request->query());

        return $this->paginated($page, fn (Landline $landline) => $this->transform($landline));
    }

    private function transform(Landline $landline): array
    {
        return [
            'id' => $landline->id,
            'number' => $landline->number,
            'city' => $landline->city,
            'price' => (int) $landline->price,
            'status' => $landline->status,
        ];
    }
}
