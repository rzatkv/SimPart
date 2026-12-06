<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhoneController extends BaseCatalogController
{
    public function index(Request $request): JsonResponse
    {
        $query = Phone::query()->where('is_available', true);

        if ($request->filled('brand')) {
            $query->where('brand', $request->query('brand'));
        }

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(fn ($w) => $w->where('brand', 'like', '%'.$q.'%')->orWhere('model', 'like', '%'.$q.'%'));
        }

        $this->applyPriceRange($query, $request);
        $this->applySort($query, $request);

        $page = $query->paginate($this->perPage($request))->appends($request->query());

        return $this->paginated($page, fn (Phone $phone) => self::transform($phone));
    }

    public function show(string $id): JsonResponse
    {
        $phone = Phone::where('is_available', true)->find($id);

        if ($phone === null) {
            return $this->notFound('گوشی یافت نشد.');
        }

        return $this->ok($this->transform($phone));
    }

    /** Shared phone shape (also used by the home bundle). */
    public static function transform(Phone $phone): array
    {
        return [
            'id' => $phone->id,
            'brand' => $phone->brand,
            'model' => $phone->model,
            'ram' => $phone->ram,
            'storage' => $phone->storage,
            'price' => (int) $phone->price,
            'discount_pct' => (int) $phone->discount_pct,
            'original_price' => $phone->originalPrice(),
        ];
    }
}
