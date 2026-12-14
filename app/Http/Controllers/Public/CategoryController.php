<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Services\BusinessSearchService;
use App\Services\SeoMetadataService;
use App\Services\PublicCacheService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(
        Request $request,
        string $slug,
        BusinessSearchService $searchService,
        SeoMetadataService $seoService,
        PublicCacheService $publicCache
    ): View {
        $category = $publicCache->remember('category:'.$slug, 3600, fn () => Category::query()
            ->select(['id', 'parent_id', 'name', 'slug', 'description', 'icon_class'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail());

        $ancestors = $category->ancestors();
        $children = $publicCache->remember('category:'.$slug.':children', 3600, fn () => $category->children()
            ->select(['id', 'parent_id', 'name', 'slug', 'icon_class'])
            ->active()
            ->ordered()
            ->get());

        $filters = [
            'category' => $category->slug,
            'city' => $request->query('city'),
            'verified' => $request->boolean('verified'),
            'premium' => $request->boolean('premium'),
            'sort' => $request->query('sort', 'relevance'),
        ];

        $businesses = $searchService->search($filters, 12);
        $cities = City::query()->select(['id', 'name', 'slug'])->active()->major()->orderBy('name')->get();
        $seo = $seoService->forCategory($category);

        return view('public.category', compact(
            'category',
            'ancestors',
            'children',
            'businesses',
            'cities',
            'filters',
            'seo'
        ));
    }
}
