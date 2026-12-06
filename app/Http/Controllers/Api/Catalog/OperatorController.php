<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Operator;
use Illuminate\Http\JsonResponse;

class OperatorController extends BaseCatalogController
{
    public function index(): JsonResponse
    {
        $operators = Operator::with('prefixes')
            ->withCount(['sims as sims_count' => fn ($q) => $q->where('is_available', true)])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Operator $operator) => $this->transform($operator));

        return $this->ok($operators);
    }

    public function show(string $key): JsonResponse
    {
        $operator = $this->findByKey($key);

        if ($operator === null) {
            return $this->notFound('اپراتور یافت نشد.');
        }

        return $this->ok($this->transform($operator));
    }

    public function prefixes(string $key): JsonResponse
    {
        $operator = $this->findByKey($key);

        if ($operator === null) {
            return $this->notFound('اپراتور یافت نشد.');
        }

        return $this->ok([
            'operator' => $operator->key,
            'prefixes' => $operator->prefixes()->orderBy('id')->pluck('prefix')->all(),
        ]);
    }

    private function findByKey(string $key): ?Operator
    {
        return Operator::with('prefixes')
            ->withCount(['sims as sims_count' => fn ($q) => $q->where('is_available', true)])
            ->where('key', $key)
            ->first();
    }

    private function transform(Operator $operator): array
    {
        return [
            'key' => $operator->key,
            'name' => $operator->name,
            'color' => $operator->color,
            'tagline' => $operator->tagline,
            'prefixes' => $operator->prefixes->pluck('prefix')->all(),
            'sims_count' => (int) $operator->sims_count,
        ];
    }
}
