<?php

namespace App\Services;

use App\Enums\BusinessStatus;
use App\Enums\VerificationStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Locality;
use App\Models\Service;
use App\Models\State;
use App\Support\GeoDistance;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

class BusinessSearchService
{
    public function __construct(private readonly PublicCacheService $publicCache) {}
    /**
     * Explicit column list for search result queries (avoids SELECT *).
     *
     * @var list<string>
     */
    public const LISTING_COLUMNS = [
        'businesses.id',
        'businesses.owner_id',
        'businesses.primary_category_id',
        'businesses.state_id',
        'businesses.city_id',
        'businesses.locality_id',
        'businesses.name',
        'businesses.slug',
        'businesses.tagline',
        'businesses.primary_phone',
        'businesses.address_line_1',
        'businesses.pincode',
        'businesses.latitude',
        'businesses.longitude',
        'businesses.status',
        'businesses.verification_status',
        'businesses.is_featured',
        'businesses.average_rating',
        'businesses.total_reviews',
        'businesses.created_at',
    ];

    /**
     * Build the base published business query with explicit columns and eager loading.
     */
    public function baseListingQuery(): Builder
    {
        return Business::query()
            ->select(self::LISTING_COLUMNS)
            ->where('businesses.status', BusinessStatus::Published->value)
            ->with([
                'primaryCategory:id,name,slug,icon_class',
                'state:id,name,slug,iso_code',
                'city:id,state_id,name,slug',
                'locality:id,city_id,name,slug,pincode',
                'activeSubscription:id,business_id,active_business_id,membership_plan_id,status,ends_at',
                'activeSubscription.membershipPlan:id,code,name,is_paid',
                'activeSubscription.payments' => fn ($q) => $q
                    ->select(['id', 'subscription_id', 'status', 'is_verified', 'verified_at', 'total_paise'])
                    ->where('status', 'captured')
                    ->where('is_verified', true)
                    ->whereNotNull('verified_at'),
                'services:id,business_id,name,slug,price_paise,price_type,is_available',
            ]);
    }

    /**
     * Execute paginated directory search across business name, category, service, city, locality, and pincode.
     *
     * @param  array<string, mixed>  $filters
     */
    public function search(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->baseListingQuery()
            ->addSelect(['businesses.cover_image_path', 'businesses.logo_path']);

        $term = trim((string) ($filters['q'] ?? ''));
        $stateFilter = trim((string) ($filters['state'] ?? ''));
        $cityFilter = trim((string) ($filters['city'] ?? ''));
        $localityFilter = trim((string) ($filters['locality'] ?? ''));
        $pincode = trim((string) ($filters['pincode'] ?? ''));
        $categoryFilter = trim((string) ($filters['category'] ?? ''));
        $verifiedOnly = (bool) ($filters['verified'] ?? false);
        $premiumOnly = (bool) ($filters['premium'] ?? false);

        // Location filters
        if ($stateFilter !== '') {
            $state = is_numeric($stateFilter)
                ? State::query()->select(['id'])->find((int) $stateFilter)
                : State::query()->select(['id'])->where('slug', $stateFilter)->first();

            if ($state) {
                $query->where('businesses.state_id', $state->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($cityFilter !== '') {
            $city = is_numeric($cityFilter)
                ? City::query()->select(['id'])->find((int) $cityFilter)
                : City::query()->select(['id'])->where('slug', $cityFilter)->first();

            if ($city) {
                $query->where('businesses.city_id', $city->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($localityFilter !== '') {
            $locality = is_numeric($localityFilter)
                ? Locality::query()->select(['id'])->find((int) $localityFilter)
                : Locality::query()->select(['id'])->where('slug', $localityFilter)->first();

            if ($locality) {
                $query->where('businesses.locality_id', $locality->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($pincode !== '' && preg_match('/^[1-9]\d{5}$/', $pincode)) {
            $query->where('businesses.pincode', $pincode);
        }

        // Category hierarchy filter (includes unlimited nested child categories)
        if ($categoryFilter !== '') {
            $category = is_numeric($categoryFilter)
                ? Category::query()->select(['id', 'parent_id'])->find((int) $categoryFilter)
                : Category::query()->select(['id', 'parent_id'])->where('slug', $categoryFilter)->first();

            if ($category) {
                $categoryIds = $category->descendantIds();
                $query->where(function (Builder $catQuery) use ($categoryIds) {
                    $catQuery->whereIn('businesses.primary_category_id', $categoryIds)
                        ->orWhereExists(function ($pivotQuery) use ($categoryIds) {
                            $pivotQuery->selectRaw('1')
                                ->from('business_category')
                                ->whereColumn('business_category.business_id', 'businesses.id')
                                ->whereIn('business_category.category_id', $categoryIds);
                        });
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($verifiedOnly) {
            $query->where('businesses.verification_status', VerificationStatus::Verified->value);
        }

        if ($premiumOnly) {
            $query->withValidPaidPremium();
        }

        // Optional proximity search (strictly gated behind explicit location consent)
        $hasConsentedCoords = (bool) ($filters['location_consent'] ?? false)
            && GeoDistance::isValidCoordinates($filters['lat'] ?? null, $filters['lng'] ?? null);

        if ($hasConsentedCoords) {
            $lat = (float) $filters['lat'];
            $lng = (float) $filters['lng'];
            $radiusKm = (float) ($filters['radius_km'] ?? 25);
            $box = GeoDistance::boundingBox($lat, $lng, $radiusKm);

            $query->whereNotNull('businesses.latitude')
                ->whereNotNull('businesses.longitude')
                ->whereBetween('businesses.latitude', [$box['min_lat'], $box['max_lat']])
                ->whereBetween('businesses.longitude', [$box['min_lng'], $box['max_lng']])
                ->selectRaw(
                    '(6371 * acos(LEAST(1.0, cos(radians(?)) * cos(radians(businesses.latitude)) * cos(radians(businesses.longitude) - radians(?)) + sin(radians(?)) * sin(radians(businesses.latitude))))) AS distance_km',
                    [$lat, $lng, $lat]
                )
                ->having('distance_km', '<=', max(1.0, min($radiusKm, 250.0)));
        }

        // Keyword search across business name/tagline/description, category, service, city, locality, and pincode
        if ($term !== '') {
            $this->applyKeywordFilter($query, $term);
        }

        // Sorting
        $sort = (string) ($filters['sort'] ?? 'relevance');
        if ($sort === 'nearest' && $hasConsentedCoords) {
            $query->orderBy('distance_km');
        } elseif ($sort === 'newest') {
            $query->orderByDesc('businesses.created_at');
        } elseif ($sort === 'rating') {
            $query->orderByDesc('businesses.average_rating')->orderByDesc('businesses.total_reviews');
        } else {
            $query->orderByDesc('businesses.is_featured')
                ->orderByRaw("CASE WHEN businesses.verification_status = 'verified' THEN 1 ELSE 0 END DESC")
                ->orderByDesc('businesses.average_rating')
                ->orderByDesc('businesses.created_at');
        }

        // Page links repeat the query string, so drop coordinates the visitor has not consented to share.
        $linkQuery = Paginator::resolveQueryString() ?? [];
        if (! $hasConsentedCoords) {
            unset($linkQuery['lat'], $linkQuery['lng']);
        }

        return $query->paginate($perPage)->appends($linkQuery);
    }

    /**
     * Return lightweight autocomplete suggestions for businesses, categories, services, and locations.
     *
     * @return array<string, Collection<int, array<string, mixed>>>
     */
    public function suggestions(string $term): array
    {
        $clean = trim($term);
        if (mb_strlen($clean) < 2) {
            return [
                'businesses' => collect(),
                'categories' => collect(),
                'services' => collect(),
                'locations' => collect(),
            ];
        }

        return $this->publicCache->remember('suggestions:'.sha1(mb_strtolower($clean)), 60, fn () => $this->buildSuggestions($clean));
    }

    private function buildSuggestions(string $clean): array
    {
        $like = $this->escapeLike($clean).'%';
        $containsLike = '%'.$this->escapeLike($clean).'%';
        $booleanQuery = $this->toBooleanFullTextQuery($clean);

        $businessesQuery = Business::query()
            ->select(['businesses.id', 'businesses.name', 'businesses.slug', 'businesses.city_id'])
            ->with(['city:id,state_id,name,slug', 'city.state:id,slug'])
            ->where('businesses.status', BusinessStatus::Published->value);

        if ($booleanQuery !== null) {
            $businessesQuery->whereRaw(
                'MATCH(businesses.name, businesses.tagline, businesses.description) AGAINST (? IN BOOLEAN MODE)',
                [$booleanQuery]
            );
        } else {
            $businessesQuery->where('businesses.name', 'like', $containsLike);
        }

        $businesses = $businessesQuery->limit(5)->get()->map(fn (Business $b) => [
            'label' => $b->name,
            'subtitle' => $b->city?->name ?? 'India',
            'url' => route('business.public.show', $b->slug),
            'type' => 'Business',
        ]);

        $categories = Category::query()
            ->select(['id', 'name', 'slug'])
            ->where('is_active', true)
            ->where('name', 'like', $containsLike)
            ->orderByDesc('is_featured')
            ->limit(5)
            ->get()
            ->map(fn (Category $c) => [
                'label' => $c->name,
                'subtitle' => 'Category',
                'url' => route('category.show', $c->slug),
                'type' => 'Category',
            ]);

        $services = Service::query()
            ->select(['services.name'])
            ->join('businesses', 'businesses.id', '=', 'services.business_id')
            ->where('businesses.status', BusinessStatus::Published->value)
            ->where('services.is_available', true)
            ->where('services.name', 'like', $containsLike)
            ->distinct()
            ->limit(5)
            ->get()
            ->map(fn (Service $s) => [
                'label' => $s->name,
                'subtitle' => 'Service',
                'url' => route('search', ['q' => $s->name]),
                'type' => 'Service',
            ]);

        $cities = City::query()
            ->select(['cities.id', 'cities.state_id', 'cities.name', 'cities.slug'])
            ->with('state:id,name,slug')
            ->where('cities.is_active', true)
            ->where('cities.name', 'like', $like)
            ->orderByDesc('cities.is_major')
            ->limit(5)
            ->get()
            ->map(fn (City $city) => [
                'label' => $city->name,
                'subtitle' => $city->state?->name ?? 'India',
                'url' => route('location.city', ['state' => $city->state->slug, 'city' => $city->slug]),
                'type' => 'City',
            ]);

        return [
            'businesses' => $businesses,
            'categories' => $categories,
            'services' => $services,
            'locations' => $cities,
        ];
    }

    private function applyKeywordFilter(Builder $query, string $term): void
    {
        if (preg_match('/^[1-9]\d{5}$/', $term)) {
            $query->where(function (Builder $pinQuery) use ($term) {
                $pinQuery->where('businesses.pincode', $term)
                    ->orWhereExists(function ($locQuery) use ($term) {
                        $locQuery->selectRaw('1')
                            ->from('localities')
                            ->whereColumn('localities.id', 'businesses.locality_id')
                            ->where('localities.pincode', $term);
                    });
            });

            return;
        }

        $booleanQuery = $this->toBooleanFullTextQuery($term);
        $containsLike = '%'.$this->escapeLike($term).'%';

        $query->where(function (Builder $outer) use ($booleanQuery, $containsLike) {
            if ($booleanQuery !== null) {
                $outer->whereRaw(
                    'MATCH(businesses.name, businesses.tagline, businesses.description) AGAINST (? IN BOOLEAN MODE)',
                    [$booleanQuery]
                );
            } else {
                $outer->where('businesses.name', 'like', $containsLike);
            }

            // Matching category or parent/child category
            $outer->orWhereExists(function ($catQuery) use ($booleanQuery, $containsLike) {
                $catQuery->selectRaw('1')
                    ->from('categories')
                    ->whereColumn('categories.id', 'businesses.primary_category_id')
                    ->where('categories.is_active', true);

                if ($booleanQuery !== null) {
                    $catQuery->whereRaw('MATCH(categories.name, categories.description) AGAINST (? IN BOOLEAN MODE)', [$booleanQuery]);
                } else {
                    $catQuery->where('categories.name', 'like', $containsLike);
                }
            });

            // Matching services offered by business
            $outer->orWhereExists(function ($svcQuery) use ($booleanQuery, $containsLike) {
                $svcQuery->selectRaw('1')
                    ->from('services')
                    ->whereColumn('services.business_id', 'businesses.id')
                    ->where('services.is_available', true);

                if ($booleanQuery !== null) {
                    $svcQuery->whereRaw('MATCH(services.name, services.short_description, services.description) AGAINST (? IN BOOLEAN MODE)', [$booleanQuery]);
                } else {
                    $svcQuery->where('services.name', 'like', $containsLike);
                }
            });

            // Matching city name
            $outer->orWhereExists(function ($cityQuery) use ($containsLike) {
                $cityQuery->selectRaw('1')
                    ->from('cities')
                    ->whereColumn('cities.id', 'businesses.city_id')
                    ->where('cities.name', 'like', $containsLike);
            });

            // Matching locality name
            $outer->orWhereExists(function ($locQuery) use ($containsLike) {
                $locQuery->selectRaw('1')
                    ->from('localities')
                    ->whereColumn('localities.id', 'businesses.locality_id')
                    ->where('localities.name', 'like', $containsLike);
            });
        });
    }

    private function toBooleanFullTextQuery(string $term): ?string
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($parts as $part) {
            if (mb_strlen($part) >= 3) {
                $tokens[] = '+'.$part.'*';
            }
        }

        return $tokens === [] ? null : implode(' ', $tokens);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
