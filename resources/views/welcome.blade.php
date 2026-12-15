@extends('layouts.app')

@section('content')
<section class="hc-hero">
    <div class="hc-hero-orb hc-hero-orb-one"></div>
    <div class="hc-hero-orb hc-hero-orb-two"></div>
    <div class="container hc-hero-content py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="hc-eyebrow mb-3"><span class="hc-eyebrow-dot"></span>India's trusted local network</div>
                <h1 class="hc-display mb-3">Find the right local business, <span>right when you need it.</span></h1>
                <p class="lead opacity-90 mb-0">
                    Search across {{ $stats['cities'] }} cities, {{ $stats['categories'] }} categories, local pincodes, and ₹99/year digital storefronts.
                </p>
                <div class="hc-hero-proof mt-4"><span><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified listings</span><span><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Across India</span><span><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Instant discovery</span></div>
            </div>
            <div class="col-lg-5">
                <div class="hc-stat-grid" aria-label="HelpConnect directory statistics">
                    <a class="hc-hero-stat-card-link" href="{{ route('search') }}" aria-label="Explore businesses">
                        <div class="hc-hero-stat-card">
                        <div class="hc-stat-icon"><i class="bi bi-buildings-fill" aria-hidden="true"></i></div>
                        <div><strong>{{ number_format(max(100, (int) $stats['businesses'])) }}+</strong><span>Businesses</span></div>
                        <i class="bi bi-arrow-up-right hc-stat-arrow" aria-hidden="true"></i>
                        </div>
                    </a>
                    <a class="hc-hero-stat-card-link" href="{{ route('home') }}#popular-categories-heading" aria-label="Explore business categories">
                        <div class="hc-hero-stat-card">
                        <div class="hc-stat-icon"><i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i></div>
                        <div><strong>{{ number_format(max(20, (int) $stats['categories'])) }}+</strong><span>Categories</span></div>
                        <i class="bi bi-arrow-up-right hc-stat-arrow" aria-hidden="true"></i>
                        </div>
                    </a>
                    <a class="hc-hero-stat-card-link" href="{{ route('home') }}#popular-cities-heading" aria-label="Explore cities">
                        <div class="hc-hero-stat-card">
                        <div class="hc-stat-icon"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i></div>
                        <div><strong>{{ number_format(max(36, (int) $stats['cities'])) }}+</strong><span>Cities across India</span></div>
                        <i class="bi bi-arrow-up-right hc-stat-arrow" aria-hidden="true"></i>
                        </div>
                    </a>
                </div>
            </div>
        </div>
        <div class="hc-search-wrap mt-5">@include('public.partials.search-bar', ['cities' => $popularCities])</div>
    </div>
</section>

<section class="hc-trust-strip" aria-label="Why use HelpConnect">
    <div class="container py-4 py-lg-3">
        <div class="hc-trust-intro d-none d-lg-flex">
            <span class="hc-trust-intro-line"></span>
            <span>Why people choose HelpConnect</span>
        </div>
        <div class="row g-2 g-lg-0 hc-trust-grid">
            <div class="col-6 col-lg-3"><div class="hc-trust-item"><span class="hc-trust-icon"><i class="bi bi-patch-check-fill" aria-hidden="true"></i></span><span><strong>Verified listings</strong><small>Quality you can trust</small></span></div></div>
            <div class="col-6 col-lg-3"><div class="hc-trust-item"><span class="hc-trust-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span><span><strong>Confident choices</strong><small>Clear details, no guesswork</small></span></div></div>
            <div class="col-6 col-lg-3"><div class="hc-trust-item"><span class="hc-trust-icon"><i class="bi bi-phone-fill" aria-hidden="true"></i></span><span><strong>Connect directly</strong><small>Reach businesses faster</small></span></div></div>
            <div class="col-6 col-lg-3"><div class="hc-trust-item"><span class="hc-trust-icon"><i class="bi bi-buildings-fill" aria-hidden="true"></i></span><span><strong>Made for India</strong><small>Local businesses, everywhere</small></span></div></div>
        </div>
    </div>
</section>

<section class="container hc-section" aria-labelledby="popular-categories-heading">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><div class="hc-kicker">Explore what's nearby</div><h2 id="popular-categories-heading" class="hc-section-title mb-0">Popular Categories</h2></div>
        <a href="{{ route('search') }}" class="hc-text-link">Browse all <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3">
        @forelse ($popularCategories as $category)
            <div class="col-6 col-md-4 col-lg-3">
                <a href="{{ route('category.show', $category->slug) }}" class="card h-100 text-decoration-none shadow-sm border-0">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="hc-category-icon">
                            <i class="bi {{ $category->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>
                        </div>
                        <div class="hc-card-label">
                            <div class="fw-semibold text-dark small">{{ $category->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $category->published_businesses_count }} listings</div>
                        </div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="hc-empty-state"><i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i><div class="fw-semibold">Categories are being curated</div><small>Explore the full directory to discover businesses as they join HelpConnect.</small></div></div>
        @endforelse
    </div>
</section>

<section class="container hc-section hc-section-tight" aria-labelledby="featured-businesses-heading">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><div class="hc-kicker">Handpicked for you</div><h2 id="featured-businesses-heading" class="hc-section-title mb-0">Featured Businesses</h2></div>
        <a href="{{ route('search', ['verified' => 1]) }}" class="hc-text-link">View verified <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3">
        @forelse ($featuredBusinesses as $business)
            <div class="col-md-6 col-lg-4">
                @include('public.partials.business-card', ['business' => $business])
            </div>
        @empty
            <div class="col-12"><div class="hc-empty-state"><i class="bi bi-stars" aria-hidden="true"></i><div class="fw-semibold">Featured businesses are coming soon</div><small>Verified local businesses will appear here as the directory grows.</small></div></div>
        @endforelse
    </div>
</section>

<section class="hc-explore-band" aria-labelledby="popular-cities-heading">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="hc-explore-heading">
                    <span class="hc-explore-heading-icon"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i></span>
                    <div><div class="hc-kicker">Made for your neighborhood</div><h2 id="popular-cities-heading" class="hc-section-title mb-0">Popular Cities in India</h2></div>
                </div>
                <div class="row g-2 hc-city-grid">
                    @forelse ($popularCities as $city)
                        @if ($city->state)
                            <div class="col-6 col-sm-4">
                                <a href="{{ route('location.city', ['state' => $city->state->slug, 'city' => $city->slug]) }}" class="hc-city-card">
                                    <span class="hc-city-card-top"><span class="hc-city-dot"></span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
                                    <strong>{{ $city->name }}</strong>
                                    <span>{{ $city->published_businesses_count }} {{ $city->published_businesses_count == 1 ? 'business' : 'businesses' }}</span>
                                </a>
                            </div>
                        @endif
                    @empty
                        <div class="col-12"><div class="hc-empty-state py-4"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><small>Popular city guides are coming soon.</small></div></div>
                    @endforelse
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hc-explore-heading">
                    <span class="hc-explore-heading-icon hc-explore-heading-icon-accent"><i class="bi bi-stars" aria-hidden="true"></i></span>
                    <div><div class="hc-kicker">Find a helping hand</div><h2 class="hc-section-title mb-0">Popular Services</h2></div>
                </div>
                <div class="hc-services-list">
                    @forelse ($popularServices as $service)
                        <a href="{{ route('search', ['q' => $service->name]) }}" class="hc-service-item">
                            <span class="hc-service-icon"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
                            <span class="hc-service-copy">
                                <strong>{{ $service->name }}</strong>
                                <small>
                                    {{ $service->business?->name }} &middot; {{ $service->business?->city?->name }}
                                </small>
                            </span>
                            <span class="hc-service-price">{{ $service->formattedPrice() }}</span>
                        </a>
                    @empty
                        <div class="hc-empty-state"><i class="bi bi-tools" aria-hidden="true"></i><small>Services will appear here as local providers join.</small></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container hc-section" aria-labelledby="premium-listings-heading">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <div class="hc-kicker">Stand out from the crowd</div><h2 id="premium-listings-heading" class="hc-section-title mb-0">Premium Business Listings</h2>
            <p class="text-muted small mb-0">Verified ₹99/year storefronts with catalogs, digital business cards, UPI, and QR codes.</p>
        </div>
        <a href="{{ route('search', ['premium' => 1]) }}" class="hc-text-link">View premium <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3">
        @forelse ($premiumBusinesses as $business)
            <div class="col-md-6 col-lg-4">
                @include('public.partials.business-card', ['business' => $business])
            </div>
        @empty
            <div class="col-12"><div class="hc-empty-state"><i class="bi bi-gem" aria-hidden="true"></i><div class="fw-semibold">Premium storefronts are launching soon</div><small>Be among the first businesses to claim a richer digital presence.</small></div></div>
        @endforelse
    </div>
</section>

<section class="container hc-section hc-section-tight" aria-labelledby="recent-businesses-heading">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><div class="hc-kicker">Fresh on HelpConnect</div><h2 id="recent-businesses-heading" class="hc-section-title mb-0">Recently Added Businesses</h2></div>
        <a href="{{ route('search', ['sort' => 'newest']) }}" class="hc-text-link">See latest <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3">
        @forelse ($recentBusinesses as $business)
            <div class="col-md-6 col-lg-4">
                @include('public.partials.business-card', ['business' => $business])
            </div>
        @empty
            <div class="col-12"><div class="hc-empty-state"><i class="bi bi-clock-history" aria-hidden="true"></i><div class="fw-semibold">New businesses will appear here</div><small>Check back soon for the latest additions to the directory.</small></div></div>
        @endforelse
    </div>
</section>

<section class="container hc-section hc-section-tight" aria-labelledby="how-helpconnect-works">
    <div class="text-center mb-4">
        <div class="hc-kicker">Simple by design</div>
        <h2 id="how-helpconnect-works" class="hc-section-title mb-2">Everything you need to find local, faster</h2>
        <p class="text-muted mb-0">A more confident way to discover, compare, and connect with businesses around you.</p>
    </div>
    <div class="row g-3">
        <div class="col-md-4"><div class="hc-how-card"><div class="hc-how-number">01</div><h3>Search with purpose</h3><p>Find businesses by category, service, city, or PIN code in seconds.</p></div></div>
        <div class="col-md-4"><div class="hc-how-card"><div class="hc-how-number">02</div><h3>Choose with confidence</h3><p>Use verified profiles, ratings, services, and location details to compare.</p></div></div>
        <div class="col-md-4"><div class="hc-how-card"><div class="hc-how-number">03</div><h3>Connect directly</h3><p>Reach the right local business without unnecessary middlemen or noise.</p></div></div>
    </div>
</section>

<section class="container hc-section hc-section-bottom">
    <div class="hc-cta-panel">
        <div class="card-body p-4 p-md-5 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <h2 class="h3 fw-bold mb-1">Grow Your Local Business on {{ config('helpconnect.platform.name') }}</h2>
                <p class="mb-0 text-light opacity-75">
                    Start with a Free Listing (₹0) or unlock your Microsite, Product &amp; Service Catalog, UPI &amp; QR Code at ₹99/year.
                </p>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <a href="{{ route('register') }}" class="btn hc-btn-accent btn-lg">Register Your Business <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</section>
@endsection
