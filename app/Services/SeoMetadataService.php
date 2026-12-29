<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\PlatformSetting;
use App\Models\State;

class SeoMetadataService
{
    /**
     * @return array{title: string, description: string, canonical: string, schema: array<string, mixed>}
     */
    public function forHome(): array
    {
        $siteName = (string) PlatformSetting::getValue('platform.name', config('helpconnect.platform.name', 'HelpConnect'));
        $canonical = route('home');

        return [
            'title' => "{$siteName} — India Local Business Directory & Discovery Platform",
            'description' => 'Find verified Indian local businesses, services, categories, pincodes, and ₹99/year digital storefronts across all states and cities.',
            'canonical' => $canonical,
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $siteName,
                'url' => $canonical,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => route('search').'?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{title: string, description: string, canonical: string, schema: array<string, mixed>}
     */
    public function forSearch(array $filters, int $totalResults): array
    {
        $siteName = (string) PlatformSetting::getValue('platform.name', config('helpconnect.platform.name', 'HelpConnect'));
        $parts = [];

        if (! empty($filters['q'])) {
            $parts[] = trim((string) $filters['q']);
        }
        if (! empty($filters['category'])) {
            $parts[] = ucwords(str_replace('-', ' ', (string) $filters['category']));
        }
        if (! empty($filters['city'])) {
            $parts[] = 'in '.ucwords(str_replace('-', ' ', (string) $filters['city']));
        } elseif (! empty($filters['pincode'])) {
            $parts[] = 'near PIN '.(string) $filters['pincode'];
        }

        $heading = $parts !== [] ? implode(' ', $parts) : 'Local Business Search';

        return [
            'title' => "{$heading} ({$totalResults} results) — {$siteName}",
            'description' => "Browse {$totalResults} verified local businesses matching {$heading} across India on {$siteName}.",
            'canonical' => route('search', array_filter([
                'q' => $filters['q'] ?? null,
                'category' => $filters['category'] ?? null,
                'state' => $filters['state'] ?? null,
                'city' => $filters['city'] ?? null,
                'locality' => $filters['locality'] ?? null,
                'pincode' => $filters['pincode'] ?? null,
            ])),
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'SearchResultsPage',
                'name' => $heading,
                'url' => url()->current(),
            ],
        ];
    }

    /**
     * @return array{title: string, description: string, canonical: string, schema: array<string, mixed>}
     */
    public function forCategory(Category $category): array
    {
        $siteName = (string) PlatformSetting::getValue('platform.name', config('helpconnect.platform.name', 'HelpConnect'));
        $canonical = route('category.show', $category->slug);

        return [
            'title' => "{$category->name} in India — Verified Local Businesses | {$siteName}",
            'description' => $category->description ?: "Explore trusted {$category->name} providers, ratings, contact numbers, and services across India.",
            'canonical' => $canonical,
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $category->name,
                'description' => $category->description,
                'url' => $canonical,
            ],
        ];
    }

    /**
     * @return array{title: string, description: string, canonical: string, schema: array<string, mixed>}
     */
    public function forCity(State $state, City $city, ?Category $category = null): array
    {
        $siteName = (string) PlatformSetting::getValue('platform.name', config('helpconnect.platform.name', 'HelpConnect'));

        if ($category) {
            $canonical = route('location.city.category', [
                'state' => $state->slug,
                'city' => $city->slug,
                'category' => $category->slug,
            ]);
            $title = "{$category->name} in {$city->name}, {$state->name} — {$siteName}";
            $description = "Find verified {$category->name} businesses in {$city->name}, {$state->name} with phone numbers, localities, and services.";
        } else {
            $canonical = route('location.city', [
                'state' => $state->slug,
                'city' => $city->slug,
            ]);
            $title = "Best Local Businesses in {$city->name}, {$state->name} — {$siteName}";
            $description = "Discover top-rated local businesses, services, and categories in {$city->name}, {$state->name} on {$siteName}.";
        }

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'schema' => [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $title,
                'description' => $description,
                'url' => $canonical,
            ],
        ];
    }

    /**
     * @return array{title: string, description: string, canonical: string, schema: array<string, mixed>}
     */
    public function forBusiness(Business $business): array
    {
        $siteName = (string) PlatformSetting::getValue('platform.name', config('helpconnect.platform.name', 'HelpConnect'));
        $canonical = route('business.public.show', $business->slug);
        $cityName = $business->city?->name ?? 'India';
        $stateName = $business->state?->name ?? '';
        $categoryName = $business->primaryCategory?->name ?? 'Local Business';

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $business->name,
            'description' => $business->tagline ?: $business->description,
            'url' => $canonical,
            'telephone' => $business->primary_phone,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $business->address_line_1,
                'addressLocality' => $cityName,
                'addressRegion' => $stateName,
                'postalCode' => $business->pincode,
                'addressCountry' => 'IN',
            ],
        ];

        if ($business->latitude !== null && $business->longitude !== null) {
            $schema['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $business->latitude,
                'longitude' => (float) $business->longitude,
            ];
        }

        if ($business->total_reviews > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $business->average_rating,
                'reviewCount' => (int) $business->total_reviews,
            ];
        }

        return [
            'title' => "{$business->name} — {$categoryName} in {$cityName} | {$siteName}",
            'description' => $business->tagline ?: "{$business->name} located at {$business->address_line_1}, {$cityName} ({$business->pincode}).",
            'canonical' => $canonical,
            'schema' => $schema,
        ];
    }
}
