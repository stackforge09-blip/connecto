@extends('layouts.app')

@section('content')
@php
    $reels = [
        ['retail-3', 'food-1', 'beauty-2', 'auto-1', 'retail-4', 'health-1'],
        ['auth', 'repair-1', 'food-5', 'retail-1', 'education-4', 'food-2'],
    ];
@endphp
<section class="s-hero" id="home-search" aria-labelledby="home-title">
    <div class="s-wrap s-hero-grid">
        <div class="s-hero-copy">
            <h1 id="home-title">
                <span class="visually-hidden">Find a good local business anywhere in India</span>
                <span aria-hidden="true">Find a good<br> local business <b>in <em id="hero-city">India</em></b></span>
            </h1>
            <p class="s-hero-queries">
                @foreach (['AC repair' => 'bi-snow', 'Dental clinic' => 'bi-heart-pulse', 'Restaurants' => 'bi-cup-hot', 'Tax filing' => 'bi-receipt'] as $query => $icon)
                    <a href="{{ route('search', ['q' => $query]) }}"><i class="bi {{ $icon }}" aria-hidden="true"></i> {{ $query }}</a>
                @endforeach
            </p>
            @include('public.partials.home-map')
            @include('public.partials.search-bar', ['cities' => $popularCities])
        </div>
        <div class="s-reel" id="hero-reel" role="button" tabindex="0" aria-label="Pause the photo gallery" aria-pressed="false" title="Hover to pause or click to toggle the photo gallery">
            <div class="s-reel-view" aria-hidden="true">
                @foreach ($reels as $reel)
                    <div class="s-reel-track">
                        @foreach ([...$reel, ...$reel] as $photo)
                            <img src="{{ asset('images/site/'.$photo.'.webp') }}" alt="" decoding="async">
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="s-section" aria-labelledby="popular-categories-heading">
    <div class="s-wrap">
        <div class="s-head">
            <h2 id="popular-categories-heading">Popular Categories</h2>
            <p>{{ number_format($stats['businesses']) }} {{ Str::plural('business', $stats['businesses']) }} in {{ number_format($stats['categories']) }} categories</p>
        </div>
        <div class="s-cats">
            @forelse ($popularCategories as $category)
                @php $photo = \App\Support\ListingPhoto::stock($category->icon_class); @endphp
                <a class="s-cat" href="{{ route('category.show', $category->slug) }}">
                    <span class="s-photo">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" loading="lazy" decoding="async">
                        @else
                            <i class="bi {{ $category->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>
                        @endif
                    </span>
                    <strong>{{ $category->name }}</strong>
                    <small>{{ number_format($category->published_businesses_count) }} {{ Str::plural('listing', $category->published_businesses_count) }}</small>
                </a>
            @empty
                <p class="s-empty">Categories will appear as the directory grows.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="s-section" aria-labelledby="featured-businesses-heading">
    <div class="s-wrap">
        <div class="s-head">
            <h2 id="featured-businesses-heading">Featured Businesses</h2>
            <a href="{{ route('search') }}">See all businesses</a>
        </div>
        <div class="s-cards s-cards-rail">
            @forelse ($featuredBusinesses as $business)
                @include('public.partials.business-card', ['business' => $business])
            @empty
                <p class="s-empty">Featured businesses will appear here as the directory grows.</p>
            @endforelse
        </div>
    </div>
</section>

@php $spotlight = $premiumBusinesses->first(); @endphp
<section class="s-section s-wash" aria-labelledby="premium-listings-heading">
    <div class="s-wrap">
        <div class="s-head">
            <h2 id="premium-listings-heading">Premium Business Listings</h2>
            <a href="{{ route('search', ['premium' => 1]) }}">See all premium</a>
        </div>
        @if ($spotlight)
            <div class="s-premium">
                <a class="s-spotlight" href="{{ route('business.public.show', $spotlight->slug) }}">
                    <span class="s-photo">@include('public.partials.listing-photo', ['business' => $spotlight])</span>
                    <span class="s-spotlight-copy">
                        <strong>{{ $spotlight->name }}</strong>
                        @if ($spotlight->tagline)<span>{{ $spotlight->tagline }}</span>@endif
                    </span>
                </a>
                @if ($premiumBusinesses->count() > 1)
                    <ul class="s-rows">
                        @foreach ($premiumBusinesses->slice(1) as $business)
                            <li>
                                <a href="{{ route('business.public.show', $business->slug) }}">
                                    <span class="s-photo s-thumb">@include('public.partials.listing-photo', ['business' => $business])</span>
                                    <span><strong>{{ $business->name }}</strong><small>{{ $business->primaryCategory?->name }}, {{ $business->city?->name }}</small></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @else
            <p class="s-empty">Premium listings will appear here when storefronts are published.</p>
        @endif
    </div>
</section>

@if ($needs->isNotEmpty())
    @include('public.partials.home-needs')
@endif

<section class="s-section" aria-labelledby="popular-cities-heading">
    <div class="s-wrap s-cities">
        <div class="s-photo s-cities-photo">
            <img src="{{ asset('images/home/city.webp') }}" alt="" loading="lazy" decoding="async">
        </div>
        <div>
            <h2 id="popular-cities-heading">Popular Cities in India</h2>
            <ul class="s-city-list">
                @forelse ($popularCities->filter(fn ($city) => $city->state && $city->published_businesses_count > 0) as $city)
                    <li>
                        <a href="{{ route('location.city', ['state' => $city->state->slug, 'city' => $city->slug]) }}">
                            {{ $city->name }} <small>{{ number_format($city->published_businesses_count) }}<span class="visually-hidden"> {{ Str::plural('business', $city->published_businesses_count) }}</span></small>
                        </a>
                    </li>
                @empty
                    <li class="s-empty">City guides will appear here as the directory grows.</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>

<section class="s-section s-discovery-section" aria-label="Popular services and new businesses">
    <div class="s-wrap s-split s-discovery-grid">
        <div class="s-discovery-panel">
            <header class="s-discovery-heading">
                <div><p class="s-discovery-kicker">Popular near you</p><h2 id="popular-services-heading">Services people are looking for</h2></div>
                <a href="{{ route('search') }}" aria-label="Browse all services"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </header>
            <ul class="s-lines">
                @forelse ($popularServices as $service)
                    <li>
                        <a href="{{ route('search', ['q' => $service->name]) }}">
                            <span><strong>{{ $service->name }}</strong><small>{{ $service->business?->name }}</small></span>
                            <span class="s-price">{{ $service->formattedPrice() }}</span>
                        </a>
                    </li>
                @empty
                    <li class="s-empty">Services will appear here as local providers join.</li>
                @endforelse
            </ul>
        </div>
        <div class="s-discovery-panel">
            <header class="s-discovery-heading">
                <div><p class="s-discovery-kicker">Fresh finds</p><h2 id="recent-businesses-heading">New businesses to discover</h2></div>
                <a href="{{ route('search', ['sort' => 'newest']) }}" aria-label="Browse recently added businesses"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </header>
            <ul class="s-rows">
                @forelse ($recentBusinesses as $business)
                    <li>
                        <a href="{{ route('business.public.show', $business->slug) }}">
                            <span class="s-photo s-thumb">@include('public.partials.listing-photo', ['business' => $business])</span>
                            <span><strong>{{ $business->name }}</strong><small>{{ $business->primaryCategory?->name }}, {{ $business->city?->name }}</small></span>
                        </a>
                    </li>
                @empty
                    <li class="s-empty">Recently added businesses will appear here.</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>

@if ($needs->isNotEmpty())
    @include('public.partials.home-steps')
@endif

@if (auth()->guest() || auth()->user()->isBusinessOwner())
    <section class="s-section" aria-labelledby="home-business-cta">
        <div class="s-wrap">
            <div class="s-owner">
                <img src="{{ asset('images/site/owner.webp') }}" width="960" height="720" alt="Shoppers choosing fabric in a textile shop in Jaipur" loading="lazy" decoding="async">
                <div>
                    <h2 id="home-business-cta">Do you run a local business?</h2>
                    <p>Put your services, prices and phone number where nearby customers are already looking.</p>
                    <a class="s-btn" href="{{ auth()->check() ? route('business.onboarding.start') : route('register') }}">Register Your Business</a>
                </div>
            </div>
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
(() => {
    // The phone plays the three steps once when it scrolls into view. Choosing a step takes over.
    const root = document.getElementById('home-steps');
    if (!root) return;
    const screens = [...root.querySelectorAll('.s-screen')];
    const steps = [...root.querySelectorAll('.s-step-list button')];
    const timers = [];
    const show = (index) => {
        screens.forEach((screen, i) => screen.classList.toggle('is-on', i === index));
        steps.forEach((step, i) => step.setAttribute('aria-pressed', i === index));
    };
    steps.forEach((step, index) => step.addEventListener('click', () => {
        timers.forEach(clearTimeout);
        seen.disconnect();
        show(index);
    }));
    const seen = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        seen.disconnect();
        root.classList.add('is-playing');
        timers.push(setTimeout(show, 2600, 1), setTimeout(show, 5200, 2));
    }, { threshold: .5 });
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) seen.observe(root.querySelector('.s-phone'));
})();
(() => {
    // "What's on your list today?" tabs: click, or arrow keys.
    const tabs = [...document.querySelectorAll('#home-needs [role="tab"]')];
    const select = (tab) => tabs.forEach((item) => {
        const on = item === tab;
        item.setAttribute('aria-selected', on);
        item.tabIndex = on ? 0 : -1;
        document.getElementById(item.getAttribute('aria-controls')).hidden = !on;
    });
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', (event) => {
            const last = tabs.length - 1;
            const next = { ArrowDown: index + 1, ArrowRight: index + 1, ArrowUp: index - 1, ArrowLeft: index - 1, Home: 0, End: last }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            const target = tabs[next > last ? 0 : next < 0 ? last : next];
            select(target);
            target.focus();
        });
    });
})();
(() => {
    const reel = document.getElementById('hero-reel');
    const toggleReel = () => {
        const paused = reel.classList.toggle('is-click-paused');
        reel.setAttribute('aria-pressed', String(paused));
        reel.setAttribute('aria-label', paused ? 'Play the photo gallery' : 'Pause the photo gallery');
    };
    reel.addEventListener('click', toggleReel);
    reel.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        toggleReel();
    });

    // The headline and map travel from city to city until the visitor picks one.
    const pins = [...document.querySelectorAll('.s-pin')];
    const name = document.getElementById('hero-city');
    const route = document.getElementById('hero-route');
    const map = document.getElementById('hero-map');
    const select = document.getElementById('hc-location-city');
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = null;
    let picked = false;
    const show = (pin) => {
        if (pin === current) return;
        if (current && pin) {
            const [x1, y1, x2, y2] = [current.dataset.x, current.dataset.y, pin.dataset.x, pin.dataset.y].map(Number);
            const lift = Math.hypot(x2 - x1, y2 - y1) * .35;
            route.setAttribute('d', `M${x1} ${y1} Q${(x1 + x2) / 2 + lift * .5} ${(y1 + y2) / 2 - lift} ${x2} ${y2}`);
            if (!still) route.animate([{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], { duration: 900, easing: 'ease-in-out' });
        } else {
            route.removeAttribute('d');
        }
        current?.classList.remove('is-active');
        pin?.classList.add('is-active');
        current = pin;
        name.textContent = pin ? pin.dataset.name : 'India';
        if (!still) name.animate([{ opacity: 0, translate: '0 .35em' }, { opacity: 1, translate: '0 0' }], { duration: 450, easing: 'ease-out' });
    };
    const pick = (slug) => {
        const pin = pins.find((item) => item.dataset.city === slug) ?? null;
        picked = Boolean(slug);
        pins.forEach((item) => item.setAttribute('aria-pressed', String(item === pin)));
        show(pin);
        if (slug && !pin) name.textContent = select.selectedOptions[0].text.trim();
    };
    pins.forEach((pin) => pin.addEventListener('click', () => {
        select.value = pin.getAttribute('aria-pressed') === 'true' ? '' : pin.dataset.city;
        if (window.jQuery) jQuery(select).trigger('change');
        else pick(select.value);
    }));
    if (window.jQuery) jQuery(select).on('change', () => pick(select.value));
    else select.addEventListener('change', () => pick(select.value));
    if (select.value) pick(select.value);
    if (!still && pins.length > 1) {
        let step = 0;
        const tour = () => {
            if (picked || document.hidden || reel.classList.contains('is-click-paused') || reel.matches(':hover, :focus-within') || map.matches(':hover, :focus-within')) return;
            show(pins[step++ % pins.length]);
        };
        setTimeout(tour, 900);
        setInterval(tour, 3000);
    }
})();
</script>
@endpush
