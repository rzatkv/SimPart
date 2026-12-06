<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Operator;
use App\Models\Sim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimController extends BaseCatalogController
{
    private const TYPE_LABELS = ['permanent' => 'دائمی', 'credit' => 'اعتباری'];

    public function index(Request $request): JsonResponse
    {
        $query = Sim::query()->with('operator')->where('is_available', true);

        if ($request->filled('operator')) {
            $operator = Operator::where('key', $request->query('operator'))->first();
            $query->where('operator_id', $operator?->id ?? -1);
        }

        if ($request->filled('prefix')) {
            $query->where('number_digits', 'like', $request->query('prefix').'%');
        }

        if (preg_match('/^[0-9]$/', (string) $request->query('digit', ''))) {
            $query->where('number_digits', 'like', '%'.$request->query('digit'));
        }

        if (in_array($request->query('type'), ['permanent', 'credit'], true)) {
            $query->where('type', $request->query('type'));
        }

        if ($request->query('round') === '1') {
            $query->where('is_round', true);
        } elseif ($request->query('round') === '0') {
            $query->where('is_round', false);
        }

        if ($request->filled('status')) {
            // Ids 1–12 have NULL status, so they are naturally excluded here.
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('condition')) {
            $query->where('condition', $request->query('condition'));
        }

        if ($request->query('top') === '1') {
            $query->where('is_top', true);
        }

        if ($request->query('best') === '1') {
            $query->where('is_best', true);
        }

        if ($request->filled('q')) {
            $digits = preg_replace('/\D/', '', $this->toEnDigits($request->query('q')));
            if ($digits !== '') {
                $query->where('number_digits', 'like', '%'.$digits.'%');
            }
        }

        $this->applyPriceRange($query, $request);

        $sort = $request->query('sort', 'expensive');
        if ($sort === 'newest') {
            // newest = highest id first (spec).
            $query->orderByDesc('id');
        } elseif ($sort === 'cheap') {
            $query->orderBy('price');
        } else {
            $query->orderByDesc('price');
        }

        $page = $query->paginate($this->perPage($request))->appends($request->query());

        return $this->paginated($page, fn (Sim $sim) => self::transform($sim));
    }

    public function show(int $id): JsonResponse
    {
        $sim = Sim::with('operator')->where('is_available', true)->find($id);

        if ($sim === null) {
            return $this->notFound('سیم‌کارت یافت نشد.');
        }

        return $this->ok($this->transform($sim));
    }

    /** Shared SIM shape (also used by the home bundle). */
    public static function transform(Sim $sim): array
    {
        return [
            'id' => (int) $sim->id,
            'operator' => $sim->operator->key,
            'operator_name' => $sim->operator->name,
            'operator_color' => $sim->operator->color,
            'number' => $sim->number,
            'number_digits' => $sim->number_digits,
            'type' => $sim->type,
            'type_label' => self::TYPE_LABELS[$sim->type] ?? $sim->type,
            'price' => (int) $sim->price,
            'discount_pct' => (int) $sim->discount_pct,
            'original_price' => $sim->originalPrice(),
            'top' => (bool) $sim->is_top,
            'best' => (bool) $sim->is_best,
            'round' => (bool) $sim->is_round,
            'status' => $sim->status,
            'condition' => $sim->condition,
            'is_available' => (bool) $sim->is_available,
        ];
    }
}
