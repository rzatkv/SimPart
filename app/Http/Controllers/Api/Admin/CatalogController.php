<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Catalog\PhoneController as UserPhoneController;
use App\Http\Controllers\Api\Catalog\SimController as UserSimController;
use App\Http\Requests\Api\Admin\StoreAccessoryRequest;
use App\Http\Requests\Api\Admin\StorePhoneRequest;
use App\Http\Requests\Api\Admin\StoreSimPackRequest;
use App\Http\Requests\Api\Admin\StoreSimRequest;
use App\Http\Requests\Api\Admin\UpdateAccessoryRequest;
use App\Http\Requests\Api\Admin\UpdatePhoneRequest;
use App\Http\Requests\Api\Admin\UpdateSimPackRequest;
use App\Http\Requests\Api\Admin\UpdateSimRequest;
use App\Models\Accessory;
use App\Models\Phone;
use App\Models\Sim;
use App\Models\SimPack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin catalog CRUD: SIMs, phones, accessories, SIM packs.
 *
 * Response shapes reuse the user-side catalog transforms (SimController
 * and PhoneController transforms are public static and shared here);
 * the admin shapes add stock / is_available, which the public shop hides.
 *
 * SIM delete is refused (422) while the SIM sits on a non-cancelled order.
 */
class CatalogController extends AdminBaseController
{
    // ------------------------------------------------------------------
    // SIMs
    // ------------------------------------------------------------------

    public function simsIndex(Request $request): JsonResponse
    {
        $query = Sim::query()->with('operator')->latest('id');

        $this->applyAvailabilityFilter($query, $request);

        $q = trim((string) $request->query('search', ''));
        if ($q !== '') {
            $digits = preg_replace('/\D/', '', $q);
            $query->where(function ($w) use ($q, $digits) {
                $w->where('number', 'like', '%'.$q.'%');
                if ($digits !== '') {
                    $w->orWhere('number_digits', 'like', '%'.$digits.'%');
                }
            });
        }

        $page = $query->paginate($this->perPage($request));
        $items = $page->getCollection()->map(fn (Sim $sim) => UserSimController::transform($sim))->all();

        return $this->ok($this->paginatorArray($page, $items));
    }

    public function simsShow(Sim $sim): JsonResponse
    {
        $sim->loadMissing('operator');

        return $this->ok(UserSimController::transform($sim));
    }

    public function simsStore(StoreSimRequest $request): JsonResponse
    {
        $sim = Sim::create($request->validated());

        return $this->ok(UserSimController::transform($sim->load('operator')), 201);
    }

    public function simsUpdate(UpdateSimRequest $request, Sim $sim): JsonResponse
    {
        $sim->update($request->validated());

        return $this->ok(UserSimController::transform($sim->fresh()->load('operator')));
    }

    public function simsDestroy(Sim $sim): JsonResponse
    {
        $onActiveOrder = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.kind', 'sim')
            ->where('order_items.item_id', (string) $sim->id)
            ->where('orders.status', '!=', 'لغو شده')
            ->exists();

        if ($onActiveOrder) {
            return $this->fail(
                'VALIDATION_ERROR',
                'این سیم‌کارت در یک سفارش فعال وجود دارد و قابل حذف نیست.',
                422
            );
        }

        $sim->delete();

        return $this->ok(['message' => 'سیم‌کارت حذف شد.']);
    }

    // ------------------------------------------------------------------
    // Phones
    // ------------------------------------------------------------------

    public function phonesIndex(Request $request): JsonResponse
    {
        $query = Phone::query()->latest('created_at');

        $this->applyAvailabilityFilter($query, $request);

        $q = trim((string) $request->query('search', ''));
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('brand', 'like', '%'.$q.'%')->orWhere('model', 'like', '%'.$q.'%'));
        }

        $page = $query->paginate($this->perPage($request));
        $items = $page->getCollection()->map(fn (Phone $phone) => $this->phoneArray($phone))->all();

        return $this->ok($this->paginatorArray($page, $items));
    }

    public function phonesShow(Phone $phone): JsonResponse
    {
        return $this->ok($this->phoneArray($phone));
    }

    public function phonesStore(StorePhoneRequest $request): JsonResponse
    {
        $phone = Phone::create($request->validated());

        return $this->ok($this->phoneArray($phone), 201);
    }

    public function phonesUpdate(UpdatePhoneRequest $request, Phone $phone): JsonResponse
    {
        $phone->update($request->validated());

        return $this->ok($this->phoneArray($phone->fresh()));
    }

    public function phonesDestroy(Phone $phone): JsonResponse
    {
        $phone->delete();

        return $this->ok(['message' => 'گوشی حذف شد.']);
    }

    // ------------------------------------------------------------------
    // Accessories
    // ------------------------------------------------------------------

    public function accessoriesIndex(Request $request): JsonResponse
    {
        $query = Accessory::query()->with('category')->latest('created_at');

        $this->applyAvailabilityFilter($query, $request);

        $q = trim((string) $request->query('search', ''));
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('brand', 'like', '%'.$q.'%'));
        }

        $page = $query->paginate($this->perPage($request));
        $items = $page->getCollection()->map(fn (Accessory $a) => $this->accessoryArray($a))->all();

        return $this->ok($this->paginatorArray($page, $items));
    }

    public function accessoriesShow(Accessory $accessory): JsonResponse
    {
        $accessory->loadMissing('category');

        return $this->ok($this->accessoryArray($accessory));
    }

    public function accessoriesStore(StoreAccessoryRequest $request): JsonResponse
    {
        $accessory = Accessory::create($request->validated());

        return $this->ok($this->accessoryArray($accessory->load('category')), 201);
    }

    public function accessoriesUpdate(UpdateAccessoryRequest $request, Accessory $accessory): JsonResponse
    {
        $accessory->update($request->validated());

        return $this->ok($this->accessoryArray($accessory->fresh()->load('category')));
    }

    public function accessoriesDestroy(Accessory $accessory): JsonResponse
    {
        $accessory->delete();

        return $this->ok(['message' => 'لوازم جانبی حذف شد.']);
    }

    // ------------------------------------------------------------------
    // SIM packs
    // ------------------------------------------------------------------

    public function packsIndex(Request $request): JsonResponse
    {
        $query = SimPack::query()->with(['operator', 'numbers'])->latest('created_at');

        $this->applyAvailabilityFilter($query, $request);

        $q = trim((string) $request->query('search', ''));
        if ($q !== '') {
            $query->where('title', 'like', '%'.$q.'%');
        }

        $page = $query->paginate($this->perPage($request));
        $items = $page->getCollection()->map(fn (SimPack $pack) => $this->packArray($pack))->all();

        return $this->ok($this->paginatorArray($page, $items));
    }

    public function packsShow(SimPack $pack): JsonResponse
    {
        $pack->loadMissing(['operator', 'numbers']);

        return $this->ok($this->packArray($pack));
    }

    public function packsStore(StoreSimPackRequest $request): JsonResponse
    {
        $data = $request->validated();
        $numbers = $data['numbers'] ?? [];
        unset($data['numbers']);

        $pack = DB::transaction(function () use ($data, $numbers) {
            $pack = SimPack::create($data);
            $this->syncPackNumbers($pack, $numbers);

            return $pack;
        });

        return $this->ok($this->packArray($pack->load(['operator', 'numbers'])), 201);
    }

    public function packsUpdate(UpdateSimPackRequest $request, SimPack $pack): JsonResponse
    {
        $data = $request->validated();
        $hasNumbers = array_key_exists('numbers', $data);
        $numbers = $data['numbers'] ?? [];
        unset($data['numbers']);

        DB::transaction(function () use ($pack, $data, $hasNumbers, $numbers) {
            $pack->update($data);
            if ($hasNumbers) {
                $this->syncPackNumbers($pack, $numbers);
            }
        });

        return $this->ok($this->packArray($pack->fresh()->load(['operator', 'numbers'])));
    }

    public function packsDestroy(SimPack $pack): JsonResponse
    {
        $pack->delete();

        return $this->ok(['message' => 'پک سیم‌کارت حذف شد.']);
    }

    // ------------------------------------------------------------------
    // Shapes + helpers
    // ------------------------------------------------------------------

    private function applyAvailabilityFilter($query, Request $request): void
    {
        if ($request->query('is_available') === '1') {
            $query->where('is_available', true);
        } elseif ($request->query('is_available') === '0') {
            $query->where('is_available', false);
        }
    }

    private function syncPackNumbers(SimPack $pack, array $numbers): void
    {
        $pack->numbers()->delete();

        foreach (array_values($numbers) as $i => $number) {
            $pack->numbers()->create(['number' => $number, 'sort_order' => $i]);
        }
    }

    private function phoneArray(Phone $phone): array
    {
        return array_merge(UserPhoneController::transform($phone), [
            'stock' => (int) $phone->stock,
            'is_available' => (bool) $phone->is_available,
        ]);
    }

    private function accessoryArray(Accessory $accessory): array
    {
        return [
            'id' => $accessory->id,
            'name' => $accessory->name,
            'category_id' => $accessory->category_id,
            'category' => $accessory->category?->key,
            'category_label' => $accessory->category?->label,
            'brand' => $accessory->brand,
            'price' => (int) $accessory->price,
            'discount_pct' => (int) $accessory->discount_pct,
            'original_price' => $accessory->originalPrice(),
            'description' => $accessory->description,
            'stock' => (int) $accessory->stock,
            'is_available' => (bool) $accessory->is_available,
        ];
    }

    private function packArray(SimPack $pack): array
    {
        return [
            'id' => $pack->id,
            'title' => $pack->title,
            'operator_id' => $pack->operator_id,
            'operator' => $pack->operator?->key,
            'operator_name' => $pack->operator?->name,
            'price' => (int) $pack->price,
            'discount_pct' => (int) $pack->discount_pct,
            'original_price' => $pack->originalPrice(),
            'description' => $pack->description,
            'stock' => (int) $pack->stock,
            'is_available' => (bool) $pack->is_available,
            'numbers' => $pack->numbers->pluck('number')->all(),
        ];
    }
}
