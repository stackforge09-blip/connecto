@extends('layouts.app')

@section('content')
<div class="bg-dark text-white py-4">
    <div class="container">
        <h1 class="h3 fw-bold mb-3">Search Indian Local Businesses</h1>
        @include('public.partials.search-bar', ['cities' => $cities, 'filters' => $filters])
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <aside class="col-lg-3" aria-label="Search filters">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Refine Results</div>
                <div class="card-body">
                    <form method="GET" action="{{ route('search') }}">
                        <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">

                        <div class="mb-3">
                            <label for="filter-category" class="form-label small fw-semibold">Category</label>
                            <select id="filter-category" name="category" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->slug }}" @selected(($filters['category'] ?? '') === $cat->slug)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="filter-state" class="form-label small fw-semibold">State / UT</label>
                            <select id="filter-state" name="state" class="form-select form-select-sm">
                                <option value="">All States</option>
                                @foreach ($states as $state)
                                    <option value="{{ $state->slug }}" @selected(($filters['state'] ?? '') === $state->slug)>{{ $state->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="filter-city" class="form-label small fw-semibold">City</label>
                            <select id="filter-city" name="city" class="form-select form-select-sm">
                                <option value="">All Cities</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->slug }}" @selected(($filters['city'] ?? '') === $city->slug)>{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($localities->isNotEmpty())
                            <div class="mb-3">
                                <label for="filter-locality" class="form-label small fw-semibold">Locality</label>
                                <select id="filter-locality" name="locality" class="form-select form-select-sm">
                                    <option value="">All Localities</option>
                                    @foreach ($localities as $loc)
                                        <option value="{{ $loc->slug }}" @selected(($filters['locality'] ?? '') === $loc->slug)>
                                            {{ $loc->name }} @if($loc->pincode) ({{ $loc->pincode }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="filter-pincode" class="form-label small fw-semibold">PIN Code</label>
                            <input type="text" id="filter-pincode" name="pincode" maxlength="6" value="{{ $filters['pincode'] ?? '' }}" placeholder="e.g. 400053" class="form-control form-control-sm">
                        </div>

                        <div class="mb-3">
                            <label for="filter-sort" class="form-label small fw-semibold">Sort By</label>
                            <select id="filter-sort" name="sort" class="form-select form-select-sm">
                                <option value="relevance" @selected(($filters['sort'] ?? 'relevance') === 'relevance')>Relevance</option>
                                <option value="rating" @selected(($filters['sort'] ?? '') === 'rating')>Highest Rated</option>
                                <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Recently Added</option>
                                @if (! empty($filters['location_consent']))
                                    <option value="nearest" @selected(($filters['sort'] ?? '') === 'nearest')>Nearest First</option>
                                @endif
                            </select>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="sidebar-verified" name="verified" value="1" @checked(! empty($filters['verified']))>
                            <label class="form-check-label small" for="sidebar-verified">Verified Businesses Only</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="sidebar-premium" name="premium" value="1" @checked(! empty($filters['premium']))>
                            <label class="form-check-label small" for="sidebar-premium">Premium Listings Only</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                            <a href="{{ route('search') }}" class="btn btn-outline-secondary btn-sm">Clear All</a>
                        </div>
                    </form>
                </div>
            </div>
        </aside>

        <section class="col-lg-9" aria-label="Search results">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="text-muted small mb-0">
                    Showing <strong>{{ $businesses->total() }}</strong> matching {{ Str::plural('business', $businesses->total()) }}
                </p>
            </div>

            <div class="row g-3">
                @forelse ($businesses as $business)
                    <div class="col-md-6">
                        @include('public.partials.business-card', ['business' => $business])
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-light border text-center py-5">
                            <h2 class="h5 fw-bold mb-1">No businesses found</h2>
                            <p class="text-muted small mb-3">Try broadening your city, locality, pincode, or category filter.</p>
                            <a href="{{ route('search') }}" class="btn btn-primary btn-sm">Reset Search</a>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $businesses->links() }}
            </div>
        </section>
    </div>
</div>
@endsection
