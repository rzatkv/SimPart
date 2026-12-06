<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\User;
use App\Services\OrderPricing;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Favorites (علاقه‌مندی‌ها) — the panel's bookmarks.
 * item_key is the catalog id exactly as the frontend uses it ('a55',
 * 'acc2', '13' for a SIM); kind tells which catalog table it belongs to.
 * Adding is idempotent: re-adding returns the existing favorite.
 */
class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $perPage = max(1, min(50, $request->integer('per_page', 15)));

        $favorites = Favorite::where('user_id', $user->id)->latest()->paginate($perPage);

        $items = $favorites->getCollection()
            ->map(fn (Favorite $favorite) => $this->resource($favorite))
            ->all();

        return $this->ok($this->paginatorArray($favorites, $items));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $validator = Validator::make($request->all(), [
            'kind' => ['required', 'string', Rule::in(OrderPricing::KINDS)],
            'item_key' => ['required', 'string', 'max:32'],
        ], [
            'kind.required' => 'نوع کالا معتبر نیست.',
            'kind.in' => 'نوع کالا معتبر نیست.',
            'item_key.required' => 'کالا مشخص نشده است.',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $kind = $request->string('kind')->toString();
        $itemKey = trim($request->string('item_key')->toString());

        $existing = Favorite::where('user_id', $user->id)
            ->where('kind', $kind)
            ->where('item_key', $itemKey)
            ->first();

        if ($existing) {
            return $this->ok($this->resource($existing));
        }

        if (OrderPricing::tryResolveItem($kind, $itemKey) === null) {
            return $this->fail('NOT_FOUND', 'این کالا یافت نشد.', 404);
        }

        $favorite = Favorite::create([
            'user_id' => $user->id,
            'kind' => $kind,
            'item_key' => $itemKey,
        ]);

        return $this->ok($this->resource($favorite), 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $this->requireUser($request);

        $favorite = Favorite::where('user_id', $user->id)->find($id);

        if (! $favorite) {
            return $this->fail('NOT_FOUND', 'علاقه‌مندی یافت نشد.', 404);
        }

        $favorite->delete();

        return $this->ok(['message' => 'از علاقه‌مندی‌ها حذف شد.']);
    }

    private function resource(Favorite $favorite): array
    {
        $resolved = OrderPricing::tryResolveItem($favorite->kind, $favorite->item_key);

        return [
            'id' => $favorite->id,
            'kind' => $favorite->kind,
            'item_key' => $favorite->item_key,
            'title' => $resolved['title'] ?? null,
            'subtitle' => $resolved['subtitle'] ?? null,
            'price' => $resolved['price'] ?? null,
            'available' => $resolved !== null && $resolved['is_available'],
            'created_at' => $favorite->created_at?->toIso8601String(),
        ];
    }

    /** Standard Laravel paginator shape (API_SPEC.md): data/links/meta. */
    private function paginatorArray(\Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator, array $items): array
    {
        return [
            'data' => $items,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    private function fail(string $code, string $message, int $status, array $fields = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    private function validationError(\Illuminate\Contracts\Validation\Validator $validator): JsonResponse
    {
        return $this->fail(
            'VALIDATION_ERROR',
            (string) $validator->errors()->first(),
            400,
            $validator->errors()->toArray()
        );
    }

    private function requireUser(Request $request): User
    {
        $user = $request->user('sanctum');

        if (! $user) {
            throw new HttpResponseException(
                $this->fail('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401)
            );
        }

        return $user;
    }
}
