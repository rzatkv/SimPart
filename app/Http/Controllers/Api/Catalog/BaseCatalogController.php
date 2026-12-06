<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class BaseCatalogController extends Controller
{
    protected function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    protected function error(string $code, string $message, int $status, array $fields = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    protected function notFound(string $message = 'موردی یافت نشد.'): JsonResponse
    {
        return $this->error('NOT_FOUND', $message, 404);
    }

    /** per_page clamped to 1..50, default 15 (spec). */
    protected function perPage(Request $request): int
    {
        return max(1, min(50, $request->integer('per_page', 15)));
    }

    /**
     * Standard list shape (spec): { data: [...], links: {first,last,prev,next},
     * meta: {current_page, per_page, total, last_page, from, to} }.
     */
    protected function paginated(LengthAwarePaginator $page, callable $transform): JsonResponse
    {
        return $this->ok([
            'data' => $page->getCollection()->map($transform)->all(),
            'links' => [
                'first' => $page->url(1),
                'last' => $page->url($page->lastPage()),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
        ]);
    }

    /**
     * Apply the standard sort: expensive (default, price desc), cheap
     * (price asc), newest (highest id / latest created first).
     */
    protected function applySort(Builder $query, Request $request): Builder
    {
        return match ($request->query('sort', 'expensive')) {
            'cheap' => $query->orderBy('price'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('price'),
        };
    }

    /** Price range filter shared by the priced list endpoints. */
    protected function applyPriceRange(Builder $query, Request $request): Builder
    {
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (int) $request->query('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (int) $request->query('max_price'));
        }

        return $query;
    }

    /** Normalize Persian/Arabic digits to English digits. */
    protected function toEnDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
