<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\StoreLandingPageRequest;
use App\Http\Requests\Api\Admin\UpdateLandingPageRequest;
use App\Models\LandingPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin landing pages (صفحات فرود): CRUD + publish/unpublish.
 * Block contents are validated against the LandingPage::BLOCK_TYPES
 * allowlist in the Form Requests.
 */
class LandingPageController extends AdminBaseController
{
    public function index(Request $request): JsonResponse
    {
        $query = LandingPage::query()->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->query('q')).'%';
            $query->where(fn ($builder) => $builder
                ->where('title', 'like', $q)
                ->orWhere('slug', 'like', $q));
        }

        $pages = $query->paginate($this->perPage($request));
        $items = $pages->getCollection()->map(fn (LandingPage $page) => $page->toArray())->all();

        return $this->ok($this->paginatorArray($pages, $items));
    }

    public function show(LandingPage $page): JsonResponse
    {
        return $this->ok($page->toArray());
    }

    public function store(StoreLandingPageRequest $request): JsonResponse
    {
        $page = LandingPage::create($request->validated());

        // fresh(): the DB default status=draft is not on the in-memory
        // model until re-read.
        return $this->ok($page->fresh()->toArray(), 201);
    }

    public function update(UpdateLandingPageRequest $request, LandingPage $page): JsonResponse
    {
        $page->update($request->validated());

        return $this->ok($page->fresh()->toArray());
    }

    public function destroy(LandingPage $page): JsonResponse
    {
        $page->delete();

        return $this->ok(['message' => 'صفحه حذف شد.']);
    }

    public function publish(LandingPage $page): JsonResponse
    {
        $page->update(['status' => 'published']);

        return $this->ok($page->fresh()->toArray());
    }

    public function unpublish(LandingPage $page): JsonResponse
    {
        $page->update(['status' => 'draft']);

        return $this->ok($page->fresh()->toArray());
    }
}
