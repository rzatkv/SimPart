<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Api\Admin\StoreBlogPostRequest;
use App\Http\Requests\Api\Admin\StoreSlideRequest;
use App\Http\Requests\Api\Admin\UpdateBlogPostRequest;
use App\Http\Requests\Api\Admin\UpdateSlideRequest;
use App\Models\BlogPost;
use App\Models\Slide;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin content: slides + blog CRUD.
 * Read: all authenticated admin roles. Write: admin,manager only (route).
 * Shapes reuse the BlogPost model's own toListArray/toArticleArray.
 */
class ContentController extends AdminBaseController
{
    // ------------------------------------------------------------------
    // Slides
    // ------------------------------------------------------------------

    public function slidesIndex(Request $request): JsonResponse
    {
        $slides = Slide::query()->orderBy('sort_order')->orderBy('id')->paginate($this->perPage($request));
        $items = $slides->getCollection()->map(fn (Slide $slide) => $this->slideArray($slide))->all();

        return $this->ok($this->paginatorArray($slides, $items));
    }

    public function slidesShow(Slide $slide): JsonResponse
    {
        return $this->ok($this->slideArray($slide));
    }

    public function slidesStore(StoreSlideRequest $request): JsonResponse
    {
        $slide = Slide::create($request->validated());

        return $this->ok($this->slideArray($slide), 201);
    }

    public function slidesUpdate(UpdateSlideRequest $request, Slide $slide): JsonResponse
    {
        $slide->update($request->validated());

        return $this->ok($this->slideArray($slide->fresh()));
    }

    public function slidesDestroy(Slide $slide): JsonResponse
    {
        $slide->delete();

        return $this->ok(['message' => 'اسلاید حذف شد.']);
    }

    // ------------------------------------------------------------------
    // Blog
    // ------------------------------------------------------------------

    public function blogIndex(Request $request): JsonResponse
    {
        $posts = BlogPost::query()->orderBy('id')->paginate($this->perPage($request));
        $items = $posts->getCollection()->map(fn (BlogPost $post) => $this->blogArray($post))->all();

        return $this->ok($this->paginatorArray($posts, $items));
    }

    public function blogShow(BlogPost $post): JsonResponse
    {
        return $this->ok($this->blogArray($post, true));
    }

    public function blogStore(StoreBlogPostRequest $request): JsonResponse
    {
        $post = BlogPost::create($request->validated());

        return $this->ok($this->blogArray($post, true), 201);
    }

    public function blogUpdate(UpdateBlogPostRequest $request, BlogPost $post): JsonResponse
    {
        $post->update($request->validated());

        return $this->ok($this->blogArray($post->fresh(), true));
    }

    public function blogDestroy(BlogPost $post): JsonResponse
    {
        $post->delete();

        return $this->ok(['message' => 'مقاله حذف شد.']);
    }

    // ------------------------------------------------------------------
    // Shapes
    // ------------------------------------------------------------------

    private function slideArray(Slide $slide): array
    {
        return [
            'id' => $slide->id,
            'badge' => $slide->badge,
            'title' => $slide->title,
            'text' => $slide->text,
            'cta' => $slide->cta,
            'category' => $slide->category,
            'media_type' => $slide->media_type,
            'media_path' => $slide->media_path,
            'media_url' => $slide->mediaUrl(),
            'poster_path' => $slide->poster_path,
            'poster_url' => $slide->posterUrl(),
            'alt' => $slide->alt,
            'sort_order' => (int) $slide->sort_order,
            'is_active' => (bool) $slide->is_active,
            'created_at' => $slide->created_at?->toIso8601String(),
            'updated_at' => $slide->updated_at?->toIso8601String(),
        ];
    }

    private function blogArray(BlogPost $post, bool $full = false): array
    {
        $base = $full ? $post->toArticleArray() : $post->toListArray();

        return array_merge($base, [
            'is_published' => (bool) $post->is_published,
            'created_at' => $post->created_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
        ]);
    }
}
