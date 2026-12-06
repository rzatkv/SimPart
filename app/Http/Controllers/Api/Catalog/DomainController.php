<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Models\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainController extends BaseCatalogController
{
    public function index(Request $request): JsonResponse
    {
        $query = Domain::query()->where('is_available', true);

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->query('q').'%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $this->applyPriceRange($query, $request);
        $this->applySort($query, $request);

        $page = $query->paginate($this->perPage($request))->appends($request->query());

        return $this->paginated($page, fn (Domain $domain) => $this->transform($domain));
    }

    private function transform(Domain $domain): array
    {
        return [
            'id' => $domain->id,
            'name' => $domain->name,
            'price' => (int) $domain->price,
            'status' => $domain->status,
        ];
    }
}
