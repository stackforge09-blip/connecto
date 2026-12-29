@extends('layouts.app')

@php
    $category = $categories->firstWhere('slug', $filters['category'] ?? null);
    $topCategories = $categories->whereNull('parent_id');
    $city = $cities->firstWhere('slug', $filters['city'] ?? null);
    $state = $states->firstWhere('slug', $filters['state'] ?? null);
    $locality = $localities->firstWhere('slug', $filters['locality'] ?? null);
    $near = ! empty($filters['location_consent']);
    $sort = $filters['sort'] ?? 'relevance';

    $what = ! empty($filters['q']) ? '“'.$filters['q'].'”' : ($category?->name ?? 'Local businesses');
    $where = collect([$locality?->name, $city?->name ?? $state?->name])->filter()->implode(', ')
        ?: (! empty($filters['pincode']) ? 'PIN '.$filters['pincode'] : 'India');

    // Coordinates never go into the page. The script below adds them back to links from the address bar.
    $active = array_filter(Arr::except($filters, ['lat', 'lng', 'radius_km']));
    $without = fn (string ...$keys) => route('search', Arr::except($active, $keys));
    $chips = array_filter([
        ! empty($filters['q']) ? ['“'.$filters['q'].'”', $without('q')] : null,
        $category ? [$category->name, $without('category')] : null,
        $locality ? [$locality->name, $without('locality')] : null,
        $city ? [$city->name, $without('city', 'locality')] : null,
        $state ? [$state->name, $without('state')] : null,
        ! empty($filters['pincode']) ? ['PIN '.$filters['pincode'], $without('pincode')] : null,
        ! empty($filters['verified']) ? ['Verified', $without('verified')] : null,
        ! empty($filters['premium']) ? ['Premium', $without('premium')] : null,
        $near ? ['Near you', $without('location_consent', 'sort'), true] : null,
    ]);
@endphp

@section('content')
<div class="s-find">
    <div class="s-wrap">
        <h1>{{ $what }} @if ($near && $where === 'India')<em>near you</em>@else in <em>{{ $where }}</em>@endif</h1>
        @include('public.partials.search-bar', ['cities' => $cities, 'filters' => $filters])
    </div>
</div>

<nav class="s-wrap s-tiles" aria-label="Categories">
    <a href="{{ $without('category') }}" @if (! $category) aria-current="true" @endif><span class="s-tile-all"><i class="bi bi-grid-fill" aria-hidden="true"></i></span>All</a>
    @foreach ($topCategories as $top)
        @php $photo = \App\Support\ListingPhoto::stock($top->icon_class); @endphp
        <a href="{{ route('search', [...$active, 'category' => $top->slug]) }}" @if ($category && in_array($top->id, [$category->id, $category->parent_id], true)) aria-current="true" @endif>
            <span>@if ($photo)<img src="{{ $photo }}" alt="" decoding="async">@else<i class="bi {{ $top->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>@endif</span>{{ $top->name }}
        </a>
    @endforeach
</nav>

<div class="s-wrap s-results">
    <aside class="s-filters" aria-label="Search filters">
        <button class="s-btn s-btn-line s-filters-toggle" type="button" aria-expanded="false" aria-controls="search-filters"><i class="bi bi-sliders" aria-hidden="true"></i> More filters</button>
        <div id="search-filters" class="s-filters-body">
            <h2>Narrow it down</h2>
            {{-- These controls belong to the search bar's form, so everything is sent together. --}}
            <div>
                <label for="filter-category" class="form-label">Category</label>
                <select id="filter-category" name="category" form="directory-search" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($topCategories as $top)
                        <option value="{{ $top->slug }}" @selected($category?->id === $top->id)>{{ $top->name }}</option>
                        @foreach ($categories->where('parent_id', $top->id) as $sub)
                            <option value="{{ $sub->slug }}" @selected($category?->id === $sub->id)>&nbsp;&nbsp;&nbsp;{{ $sub->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-state" class="form-label">State / UT</label>
                <select id="filter-state" name="state" form="directory-search" class="form-select">
                    <option value="">All states</option>
                    @foreach ($states as $option)
                        <option value="{{ $option->slug }}" @selected($state?->id === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($localities->isNotEmpty())
                <div>
                    <label for="filter-locality" class="form-label">Area in {{ $city?->name }}</label>
                    <select id="filter-locality" name="locality" form="directory-search" class="form-select">
                        <option value="">All areas</option>
                        @foreach ($localities as $option)
                            <option value="{{ $option->slug }}" @selected($locality?->id === $option->id)>{{ $option->name }}@if ($option->pincode) ({{ $option->pincode }})@endif</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="filter-pincode" class="form-label">PIN code</label>
                <input type="text" id="filter-pincode" name="pincode" form="directory-search" maxlength="6" inputmode="numeric" value="{{ $filters['pincode'] ?? '' }}" placeholder="e.g. 400053" class="form-control">
            </div>
            <button type="submit" form="directory-search" class="s-btn s-btn-wide">Apply filters</button>
        </div>
    </aside>

    <section aria-labelledby="results-heading">
        <div class="s-toolbar">
            <h2 id="results-heading" class="s-count">{{ number_format($businesses->total()) }} {{ Str::plural('business', $businesses->total()) }}@if (! empty($filters['q'])) for “{{ $filters['q'] }}”@endif</h2>
            <label for="filter-sort" class="visually-hidden">Sort by</label>
            <select id="filter-sort" name="sort" form="directory-search" class="form-select">
                <option value="relevance">Best match</option>
                <option value="rating" @selected($sort === 'rating')>Highest rated</option>
                <option value="newest" @selected($sort === 'newest')>Recently added</option>
                @if ($near)
                    <option value="nearest" @selected($sort === 'nearest')>Nearest first</option>
                @endif
            </select>
            @include('public.partials.view-switch')
        </div>

        @if ($chips)
            <ul class="s-active" aria-label="Active filters">
                @foreach ($chips as $chip)
                    <li><a href="{{ $chip[1] }}" @isset($chip[2]) data-no-location @endisset aria-label="Remove {{ $chip[0] }}">{{ $chip[0] }} <i class="bi bi-x-lg" aria-hidden="true"></i></a></li>
                @endforeach
                <li><a class="s-link" href="{{ route('search') }}" data-no-location>Clear all</a></li>
            </ul>
        @endif

        <div class="s-finds" id="results-list">
            @forelse ($businesses as $business)
                @include('public.partials.search-result', ['business' => $business])
            @empty
                <div class="s-empty">
                    <h3>No businesses found</h3>
                    <p>Remove a filter above, or start again with one of the categories.</p>
                    <a href="{{ route('search') }}" class="s-btn">Reset search</a>
                </div>
            @endforelse
        </div>
        <div class="s-pages">{{ $businesses->links() }}</div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('directory-search');
    const byId = (id) => document.getElementById(id);

    const toggle = document.querySelector('.s-filters-toggle');
    toggle.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', open);
        byId('search-filters').classList.toggle('is-open', open);
    });

    // Keep the visitor's shared location while they filter.
    const url = new URLSearchParams(location.search);
    if (url.get('location_consent') === '1' && url.get('lat') && url.get('lng')) {
        byId('hc-lat').value = url.get('lat');
        byId('hc-lng').value = url.get('lng');
        document.querySelectorAll('.s-tiles a, .s-active a:not([data-no-location])').forEach((link) => {
            const target = new URL(link.href);
            ['lat', 'lng', 'radius_km'].forEach((key) => url.get(key) && target.searchParams.set(key, url.get(key)));
            link.href = target;
        });
    }

    // Leave empty fields out of the address.
    form.addEventListener('formdata', ({ formData }) => {
        [...formData].forEach(([key, value]) => {
            if (!value || (key === 'sort' && value === 'relevance') || (key === 'location_consent' && value === '0')) formData.delete(key);
        });
    });

    // Choosing an option updates the results straight away.
    const clear = (...ids) => ids.forEach((id) => { if (byId(id)) byId(id).value = ''; });
    const city = byId('hc-location-city');
    const onCity = () => { clear('filter-state', 'filter-locality'); form.requestSubmit(); };
    if (window.jQuery) jQuery(city).on('change', onCity);
    else city.addEventListener('change', onCity);
    byId('filter-state').addEventListener('change', () => { clear('hc-location-city', 'filter-locality'); form.requestSubmit(); });
    ['filter-category', 'filter-locality', 'filter-sort', 'hc-verified-filter', 'hc-premium-filter'].forEach((id) => {
        byId(id)?.addEventListener('change', () => form.requestSubmit());
    });
})();
</script>
@endpush
