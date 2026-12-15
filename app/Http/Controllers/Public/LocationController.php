<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\Locality;
use App\Models\State;
use App\Services\BusinessSearchService;
use App\Services\SeoMetadataService;
use App\Services\PublicCacheService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function city(
        Request $request,
        string $stateSlug,
        string $citySlug,
        BusinessSearchService $searchService,
        SeoMetadataService $seoService,
        PublicCacheService $publicCache
    ): View {
        return $this->renderLocationDirectory($request, $stateSlug, $citySlug, null, $searchService, $seoService, $publicCache);
    }

    public function cityCategory(
        Request $request,
        string $stateSlug,
        string $citySlug,
        string $categorySlug,
        BusinessSearchService $searchService,
        SeoMetadataService $seoService,
        PublicCacheService $publicCache
    ): View {
        return $this->renderLocationDirectory($request, $stateSlug, $citySlug, $categorySlug, $searchService, $seoService, $publicCache);
    }

    private function renderLocationDirectory(
        Request $request,
        string $stateSlug,
        string $citySlug,
        ?string $categorySlug,
        BusinessSearchService $searchService,
        SeoMetadataService $seoService,
        PublicCacheService $publicCache
    ): View {
        $state = $publicCache->remember('location:state:'.$stateSlug, 3600, fn () => State::query()
            ->select(['id', 'name', 'slug', 'iso_code'])
            ->active()
            ->where('slug', $stateSlug)
            ->firstOrFail());

        $city = $publicCache->remember('location:city:'.$stateSlug.':'.$citySlug, 3600, fn () => City::query()
            ->select(['id', 'state_id', 'name', 'slug', 'std_code'])
            ->where('state_id', $state->id)
            ->active()
            ->where('slug', $citySlug)
            ->firstOrFail());

        $category = null;
        if ($categorySlug !== null) {
            $category = $publicCache->remember('category:'.$categorySlug, 3600, fn () => Category::query()
                ->select(['id', 'parent_id', 'name', 'slug', 'description', 'icon_class'])
                ->active()
                ->where('slug', $categorySlug)
                ->firstOrFail());
        }

        $filters = [
            'state' => $state->slug,
            'city' => $city->slug,
            'locality' => $request->query('locality'),
            'category' => $category?->slug,
            'verified' => $request->boolean('verified'),
            'premium' => $request->boolean('premium'),
            'sort' => $request->query('sort', 'relevance'),
        ];

        $businesses = $searchService->search($filters, 12);

        $localities = $publicCache->remember('location:localities:'.$city->id, 3600, fn () => Locality::query()
            ->select(['id', 'city_id', 'name', 'slug', 'pincode'])
            ->where('city_id', $city->id)
            ->active()
            ->orderBy('name')
            ->get());

        $categories = $publicCache->remember('location:categories:featured', 3600, fn () => Category::query()
            ->select(['id', 'parent_id', 'name', 'slug', 'icon_class'])
            ->active()
            ->featured()
            ->ordered()
            ->get());

        $seo = $seoService->forCity($state, $city, $category);

        return view('public.location', compact(
            'state',
            'city',
            'category',
            'businesses',
            'localities',
            'categories',
            'filters',
            'seo'
        ));
    }
}
