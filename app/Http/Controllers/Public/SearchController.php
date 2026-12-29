<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\Locality;
use App\Models\State;
use App\Services\BusinessSearchService;
use App\Services\SeoMetadataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(
        Request $request,
        BusinessSearchService $searchService,
        SeoMetadataService $seoService
    ): View {
        $filters = $request->only([
            'q',
            'state',
            'city',
            'locality',
            'pincode',
            'category',
            'verified',
            'premium',
            'sort',
            'location_consent',
            'lat',
            'lng',
            'radius_km',
        ]);

        // Only honor coordinates when explicit user consent is granted
        $filters['location_consent'] = $request->boolean('location_consent');
        if (! $filters['location_consent']) {
            unset($filters['lat'], $filters['lng']);
        }

        $businesses = $searchService->search($filters, 12);
        $seo = $seoService->forSearch($filters, $businesses->total());

        $states = State::query()->select(['id', 'name', 'slug'])->active()->ordered()->get();
        $cities = City::query()
            ->select(['id', 'state_id', 'name', 'slug'])
            ->active()
            ->orderByDesc('is_major')
            ->orderBy('name')
            ->get();
        $categories = Category::query()->select(['id', 'parent_id', 'name', 'slug', 'icon_class'])->active()->ordered()->get();

        $localities = collect();
        if (! empty($filters['city'])) {
            $selectedCity = is_numeric($filters['city'])
                ? City::query()->select(['id'])->find((int) $filters['city'])
                : City::query()->select(['id'])->where('slug', $filters['city'])->first();

            if ($selectedCity) {
                $localities = Locality::query()
                    ->select(['id', 'city_id', 'name', 'slug', 'pincode'])
                    ->where('city_id', $selectedCity->id)
                    ->active()
                    ->orderBy('name')
                    ->get();
            }
        }

        return view('public.search', compact(
            'businesses',
            'filters',
            'seo',
            'states',
            'cities',
            'localities',
            'categories'
        ));
    }

    public function suggestions(Request $request, BusinessSearchService $searchService): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        $results = $searchService->suggestions($term);

        return response()->json([
            'query' => $term,
            'groups' => [
                'categories' => $results['categories']->values(),
                'locations' => $results['locations']->values(),
                'services' => $results['services']->values(),
                'businesses' => $results['businesses']->values(),
            ],
        ]);
    }
}
