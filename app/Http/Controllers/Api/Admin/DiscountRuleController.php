<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\StoreDiscountRuleRequest;
use App\Http\Requests\Api\Admin\UpdateDiscountRuleRequest;
use App\Models\DiscountRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin discount rules (قوانین تخفیف): CRUD. Enforcement of the rules
 * at checkout is a later task — this round only manages them.
 */
class DiscountRuleController extends AdminBaseController
{
    public function index(Request $request): JsonResponse
    {
        $query = DiscountRule::query()->orderBy('id', 'desc');

        if ($request->filled('active')) {
            $query->where('active', $request->boolean('active'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('q')) {
            $query->where('code', 'like', '%'.trim((string) $request->query('q')).'%');
        }

        $rules = $query->paginate($this->perPage($request));
        $items = $rules->getCollection()->map(fn (DiscountRule $rule) => $this->ruleArray($rule))->all();

        return $this->ok($this->paginatorArray($rules, $items));
    }

    public function show(DiscountRule $rule): JsonResponse
    {
        return $this->ok($this->ruleArray($rule));
    }

    public function store(StoreDiscountRuleRequest $request): JsonResponse
    {
        $rule = DiscountRule::create($request->validated());

        // fresh(): DB defaults (active=true, applies_to=store) are not
        // on the in-memory model until re-read.
        return $this->ok($this->ruleArray($rule->fresh()), 201);
    }

    public function update(UpdateDiscountRuleRequest $request, DiscountRule $rule): JsonResponse
    {
        $rule->update($request->validated());

        return $this->ok($this->ruleArray($rule->fresh()));
    }

    public function destroy(DiscountRule $rule): JsonResponse
    {
        $rule->delete();

        return $this->ok(['message' => 'قانون تخفیف حذف شد.']);
    }

    private function ruleArray(DiscountRule $rule): array
    {
        $data = $rule->toArray();
        $data['is_usable'] = $rule->isUsable();

        return $data;
    }
}
