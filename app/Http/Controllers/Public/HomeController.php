<?php

namespace App\Http\Controllers\Public;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Service;
use App\Models\State;
use App\Services\BusinessSearchService;
use App\Services\SeoMetadataService;
use App\Services\PublicCacheService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** "What's on your list today?": category slug => [the need in plain words, photo]. */
    private const NEEDS = [
        'restaurants-food' => ['Somewhere good to eat', 'food-2'],
        'home-repair-services' => ['Something at home is broken', 'repair-1'],
        'automobiles-garages' => ['The car or bike needs work', 'auto-3'],
        'healthcare-clinics' => ['Someone needs a check-up', 'health-2'],
        'beauty-wellness' => ['Time to look your best', 'beauty-2'],
        'financial-legal' => ['Tax and paperwork are due', 'finance-3'],
    ];

    public function index(BusinessSearchService $searchService, SeoMetadataService $seoService, PublicCacheService $publicCache): View
    {
        $seo = $seoService->forHome();

        $hasTables = Schema::hasTable('businesses')
            && Schema::hasTable('categories')
            && Schema::hasTable('cities')
            && Schema::hasTable('states');

        if (! $hasTables) {
            return view('welcome', [
                'seo' => $seo,
                'states' => collect(),
                'popularCities' => collect(),
                'popularCategories' => collect(),
                'featuredBusinesses' => collect(),
                'popularServices' => collect(),
                'recentBusinesses' => collect(),
                'premiumBusinesses' => collect(),
                'needs' => collect(),
                'stats' => ['states' => 0, 'cities' => 0, 'categories' => 0, 'businesses' => 0],
            ]);
        }

        $states = $publicCache->remember('home:states', 3600, fn () => State::query()
            ->select(['id', 'name', 'slug', 'iso_code'])
            ->active()
            ->ordered()
            ->get());

        $popularCities = $publicCache->remember('home:popular-cities', 600, fn () => City::query()
            ->select(['cities.id', 'cities.state_id', 'cities.name', 'cities.slug', 'cities.is_major'])
            ->with('state:id,name,slug')
            ->withCount(['businesses as published_businesses_count' => fn ($q) => $q->where('status', BusinessStatus::Published->value)])
            ->active()
            ->major()
            ->orderByDesc('published_businesses_count')
            ->orderBy('cities.sort_order')
            ->limit(12)
            ->get());

        $popularCategories = $publicCache->remember('home:popular-categories', 600, fn () => Category::query()
            ->select(['id', 'parent_id', 'name', 'slug', 'icon_class', 'sort_order'])
            ->withCount(['primaryBusinesses as published_businesses_count' => fn ($q) => $q->where('status', BusinessStatus::Published->value)])
            ->active()
            ->featured()
            ->ordered()
            ->limit(8)
            ->get());

        $featuredBusinesses = $publicCache->remember('home:featured-businesses', 120, fn () => $searchService->baseListingQuery()
            ->addSelect(['businesses.cover_image_path', 'businesses.logo_path'])
            ->where('businesses.is_featured', true)
            ->orderByDesc('businesses.average_rating')
            ->limit(6)
            ->get());

        $recentBusinesses = $publicCache->remember('home:recent-businesses', 120, fn () => $searchService->baseListingQuery()
            ->orderByDesc('businesses.created_at')
            ->limit(6)
            ->get());

        $premiumBusinesses = $publicCache->remember('home:premium-businesses', 120, fn () => $searchService->baseListingQuery()
            ->addSelect(['businesses.cover_image_path', 'businesses.logo_path'])
            ->withValidPaidPremium()
            ->orderByDesc('businesses.average_rating')
            ->orderByDesc('businesses.created_at')
            ->limit(6)
            ->get());

        $popularServices = $publicCache->remember('home:popular-services', 300, fn () => Service::query()
            ->select([
                'services.id',
                'services.business_id',
                'services.name',
                'services.slug',
                'services.price_paise',
                'services.price_type',
            ])
            ->join('businesses', 'businesses.id', '=', 'services.business_id')
            ->where('businesses.status', BusinessStatus::Published->value)
            ->where('services.is_available', true)
            ->with([
                'business:id,name,slug,city_id',
                'business.city:id,name,slug',
            ])
            ->orderByDesc('services.is_featured')
            ->orderBy('services.name')
            ->limit(8)
            ->get());

        $needs = $publicCache->remember('home:needs', 300, function () use ($searchService) {
            $categories = Category::query()->active()->whereIn('slug', array_keys(self::NEEDS))->get()->keyBy('slug');

            return collect(self::NEEDS)
                ->filter(fn (array $need, string $slug) => $categories->has($slug))
                ->map(fn (array $need, string $slug) => [
                    'title' => $need[0],
                    'photo' => $need[1],
                    'category' => $categories[$slug],
                    'businesses' => $searchService->baseListingQuery()
                        ->whereIn('businesses.primary_category_id', [$categories[$slug]->id, ...$categories[$slug]->descendantIds()])
                        ->orderByDesc('businesses.average_rating')
                        ->orderByDesc('businesses.total_reviews')
                        ->limit(3)
                        ->get(),
                ])
                ->filter(fn (array $need) => $need['businesses']->isNotEmpty())
                ->values();
        });

        $stats = $publicCache->remember('home:stats', 300, fn () => [
            'states' => $states->count(),
            'cities' => City::query()->active()->count(),
            'categories' => Category::query()->active()->count(),
            'businesses' => Business::query()->published()->count(),
        ]);

        return view('welcome', compact(
            'seo',
            'states',
            'popularCities',
            'popularCategories',
            'featuredBusinesses',
            'popularServices',
            'recentBusinesses',
            'premiumBusinesses',
            'needs',
            'stats'
        ));
    }
}
