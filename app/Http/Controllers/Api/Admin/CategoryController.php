<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\AssignCategoryProductRequest;
use App\Http\Requests\Api\Admin\StoreCategoryRequest;
use App\Http\Requests\Api\Admin\UpdateCategoryRequest;
use App\Models\Accessory;
use App\Models\AccessoryCategory;
use App\Models\Category;
use App\Models\CategoryProduct;
use App\Services\OrderPricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin categories: the shop chips (categories table) and the accessory
 * groups (accessory_categories table) behind one controller, chosen by
 * the ?kind= query param ('shop' default, 'accessory').
 *
 * Assign (POST /categories/{category}/assign {kind, product_id}):
 * - accessory category + kind=accessory → sets accessories.category_id.
 * - shop category + any product kind → a category_product pivot row
 *   (the product must exist in the catalog, checked via OrderPricing).
 */
class CategoryController extends AdminBaseController
{
    public const KINDS = ['shop', 'accessory'];

    private function isAccessory(Request $request): bool
    {
        return $request->query('kind') === 'accessory';
    }

    /** Resolve the category row from the id + ?kind= table selector. */
    private function resolve(Request $request, int $id): Model
    {
        $category = $this->isAccessory($request)
            ? AccessoryCategory::query()->find($id)
            : Category::query()->find($id);

        if (! $category) {
            throw new HttpResponseException($this->notFound('دسته‌بندی یافت نشد.'));
        }

        return $category;
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->isAccessory($request)
            ? AccessoryCategory::query()
            : Category::query();

        $query->orderBy('sort_order')->orderBy('id');

        if ($request->filled('is_visible')) {
            $query->where('is_visible', $request->boolean('is_visible'));
        }

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->query('q')).'%';
            $query->where(fn ($builder) => $builder
                ->where('label', 'like', $q)
                ->orWhere('key', 'like', $q));
        }

        $page = $query->paginate($this->perPage($request));
        $items = $page->getCollection()->map(fn (Model $category) => $this->categoryArray($request, $category))->all();

        return $this->ok($this->paginatorArray($page, $items));
    }

    public function show(Request $request, int $category): JsonResponse
    {
        return $this->ok($this->categoryArray($request, $this->resolve($request, $category)));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->isAccessory($request) ? new AccessoryCategory() : new Category();
        // forceFill: is_visible is not in the models' $fillable (owned by
        // the catalog build); the validated payload is safe to fill.
        $category->forceFill($request->validated());
        $category->save();

        return $this->ok($this->categoryArray($request, $category->fresh()), 201);
    }

    public function update(UpdateCategoryRequest $request, int $category): JsonResponse
    {
        $model = $this->resolve($request, $category);
        $model->forceFill($request->validated());
        $model->save();

        return $this->ok($this->categoryArray($request, $model->fresh()));
    }

    public function destroy(Request $request, int $category): JsonResponse
    {
        $model = $this->resolve($request, $category);

        if ($model->key === 'all') {
            return $this->fail('VALIDATION_ERROR', 'دسته‌بندی «همه» قابل حذف نیست.', 400, [
                'key' => ['دسته‌بندی «همه» قابل حذف نیست.'],
            ]);
        }

        if ($model instanceof AccessoryCategory && $model->accessories()->exists()) {
            return $this->fail('VALIDATION_ERROR', 'این دسته‌بندی دارای کالا است؛ ابتدا کالاها را به دسته‌بندی دیگری منتقل کنید.', 400, [
                'key' => ['این دسته‌بندی دارای کالا است.'],
            ]);
        }

        $model->delete();

        return $this->ok(['message' => 'دسته‌بندی حذف شد.']);
    }

    public function assign(AssignCategoryProductRequest $request, int $category): JsonResponse
    {
        $model = $this->resolve($request, $category);
        $data = $request->validated();

        if ($model instanceof AccessoryCategory) {
            if ($data['kind'] !== 'accessory') {
                return $this->fail('VALIDATION_ERROR', 'به دسته‌بندی لوازم جانبی فقط کالای لوازم جانبی می‌توان اختصاص داد.', 400, [
                    'kind' => ['به دسته‌بندی لوازم جانبی فقط کالای لوازم جانبی می‌توان اختصاص داد.'],
                ]);
            }

            $accessory = Accessory::query()->find($data['product_id']);

            if (! $accessory) {
                return $this->notFound('کالای موردنظر یافت نشد.');
            }

            $accessory->update(['category_id' => $model->id]);

            return $this->ok([
                'category' => $this->categoryArray($request, $model->fresh()),
                'product' => [
                    'kind' => 'accessory',
                    'id' => $accessory->id,
                    'name' => $accessory->name,
                    'category_id' => $accessory->category_id,
                ],
            ]);
        }

        $resolved = OrderPricing::tryResolveItem($data['kind'], $data['product_id']);

        if (! $resolved) {
            return $this->notFound('کالای موردنظر یافت نشد.');
        }

        $pivot = CategoryProduct::firstOrCreate(
            [
                'category_id' => $model->id,
                'kind' => $data['kind'],
                'product_id' => (string) $data['product_id'],
            ],
            ['sort_order' => $data['sort_order'] ?? 0]
        );

        return $this->ok([
            'category' => $this->categoryArray($request, $model->fresh()),
            'product' => array_merge($resolved, ['sort_order' => $pivot->sort_order]),
        ], 201);
    }

    private function categoryArray(Request $request, Model $category): array
    {
        $data = $category->toArray();
        $data['kind'] = $this->isAccessory($request) ? 'accessory' : 'shop';
        // The catalog models carry no casts — normalize the flag to a
        // real boolean so the API never leaks MySQL's 1/0.
        $data['is_visible'] = (bool) ($category->is_visible ?? true);

        if ($category instanceof AccessoryCategory) {
            $data['products_count'] = $category->accessories()->count();
        } else {
            $data['products_count'] = CategoryProduct::query()
                ->where('category_id', $category->id)->count();
        }

        return $data;
    }
}
