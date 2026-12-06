<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\StoreCampaignRequest;
use App\Http\Requests\Api\Admin\UpdateCampaignRequest;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin campaigns (کمپین‌ها): CRUD + publish/unpublish + active list.
 * Admin only in this round — the storefront active-campaign endpoint
 * belongs to a later task.
 */
class CampaignController extends AdminBaseController
{
    public function index(Request $request): JsonResponse
    {
        $query = Campaign::query()->with('targetGroup')->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('target_group_id')) {
            $query->where('target_group_id', (int) $request->query('target_group_id'));
        }

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->query('q')).'%';
            $query->where(fn ($builder) => $builder
                ->where('title', 'like', $q)
                ->orWhere('slug', 'like', $q));
        }

        $campaigns = $query->paginate($this->perPage($request));
        $items = $campaigns->getCollection()->map(fn (Campaign $campaign) => $campaign->toArray())->all();

        return $this->ok($this->paginatorArray($campaigns, $items));
    }

    public function show(Campaign $campaign): JsonResponse
    {
        return $this->ok($campaign->load('targetGroup')->toArray());
    }

    public function store(StoreCampaignRequest $request): JsonResponse
    {
        $campaign = Campaign::create($request->validated());

        // fresh(): DB defaults (status=draft, applies_to=store) are not
        // on the in-memory model until re-read.
        return $this->ok($campaign->fresh()->load('targetGroup')->toArray(), 201);
    }

    public function update(UpdateCampaignRequest $request, Campaign $campaign): JsonResponse
    {
        $campaign->update($request->validated());

        return $this->ok($campaign->fresh()->load('targetGroup')->toArray());
    }

    public function destroy(Campaign $campaign): JsonResponse
    {
        $campaign->delete();

        return $this->ok(['message' => 'کمپین حذف شد.']);
    }

    public function publish(Campaign $campaign): JsonResponse
    {
        $campaign->update(['status' => 'published']);

        return $this->ok($campaign->fresh()->load('targetGroup')->toArray());
    }

    public function unpublish(Campaign $campaign): JsonResponse
    {
        $campaign->update(['status' => 'draft']);

        return $this->ok($campaign->fresh()->load('targetGroup')->toArray());
    }

    /** Currently active campaigns (admin view — not the storefront). */
    public function active(Request $request): JsonResponse
    {
        $campaigns = Campaign::query()->with('targetGroup')->active()
            ->orderBy('starts_at')->orderBy('id')
            ->paginate($this->perPage($request));
        $items = $campaigns->getCollection()->map(fn (Campaign $campaign) => $campaign->toArray())->all();

        return $this->ok($this->paginatorArray($campaigns, $items));
    }
}
