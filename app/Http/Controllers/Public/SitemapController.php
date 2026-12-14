<?php

namespace App\Http\Controllers\Public;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('search'), 'priority' => '0.9', 'changefreq' => 'daily'],
        ];

        $categories = Category::query()
            ->select(['id', 'slug', 'updated_at', 'is_featured'])
            ->active()
            ->orderByDesc('is_featured')
            ->get();

        foreach ($categories as $category) {
            $urls[] = [
                'loc' => route('category.show', $category->slug),
                'lastmod' => $category->updated_at?->toAtomString(),
                'priority' => $category->is_featured ? '0.8' : '0.7',
                'changefreq' => 'weekly',
            ];
        }

        $cities = City::query()
            ->select(['cities.id', 'cities.state_id', 'cities.slug', 'cities.updated_at', 'cities.is_major'])
            ->with('state:id,slug')
            ->active()
            ->orderByDesc('is_major')
            ->get();

        foreach ($cities as $city) {
            if (! $city->state) {
                continue;
            }

            $urls[] = [
                'loc' => route('location.city', ['state' => $city->state->slug, 'city' => $city->slug]),
                'lastmod' => $city->updated_at?->toAtomString(),
                'priority' => $city->is_major ? '0.8' : '0.6',
                'changefreq' => 'weekly',
            ];

            if ($city->is_major) {
                foreach ($categories->where('is_featured', true)->take(5) as $featuredCat) {
                    $urls[] = [
                        'loc' => route('location.city.category', [
                            'state' => $city->state->slug,
                            'city' => $city->slug,
                            'category' => $featuredCat->slug,
                        ]),
                        'priority' => '0.7',
                        'changefreq' => 'weekly',
                    ];
                }
            }
        }

        $businesses = Business::query()
            ->select(['slug', 'updated_at'])
            ->where('status', BusinessStatus::Published->value)
            ->orderByDesc('updated_at')
            ->limit(1000)
            ->get();

        foreach ($businesses as $business) {
            $urls[] = [
                'loc' => route('business.public.show', $business->slug),
                'lastmod' => $business->updated_at?->toAtomString(),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        $xml = view('public.sitemap', compact('urls'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
