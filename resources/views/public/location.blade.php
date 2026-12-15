@extends('layouts.app')

@section('content')
<div class="hc-location-hero">
    <div class="container">
        <nav aria-label="breadcrumb" class="hc-location-breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('search', ['state' => $state->slug]) }}">{{ $state->name }}</a></li>
                @if ($category)
                    <li class="breadcrumb-item">
                        <a href="{{ route('location.city', ['state' => $state->slug, 'city' => $city->slug]) }}">{{ $city->name }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
                @else
                    <li class="breadcrumb-item active" aria-current="page">{{ $city->name }}</li>
                @endif
            </ol>
        </nav>

        <div class="hc-location-hero-content">
            <div class="hc-location-mark"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i></div>
            <div>
                <div class="hc-kicker">Local discovery guide</div>
                <h1 class="hc-location-title mb-2">
                    {{ $category ? "{$category->name} in {$city->name}" : "Local Businesses in {$city->name}" }}, {{ $state->name }}
                </h1>
                <p class="hc-location-subtitle mb-0">
                    Explore {{ $businesses->total() }} verified &amp; local {{ Str::plural('listing', $businesses->total()) }} in {{ $city->name }}
                    @if ($city->std_code) <span>&middot; STD {{ $city->std_code }}</span> @endif
                </p>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    @if ($localities->isNotEmpty())
        <div class="mb-3">
            <span class="small fw-semibold text-muted me-2">Localities:</span>
            <a href="{{ url()->current() }}" class="badge rounded-pill text-decoration-none {{ empty($filters['locality']) ? 'text-bg-primary' : 'text-bg-light border text-dark' }}">All</a>
            @foreach ($localities as $locality)
                <a href="{{ url()->current().'?locality='.$locality->slug }}" class="badge rounded-pill text-decoration-none {{ ($filters['locality'] ?? '') === $locality->slug ? 'text-bg-primary' : 'text-bg-light border text-dark' }}">
                    {{ $locality->name }} ({{ $locality->pincode }})
                </a>
            @endforeach
        </div>
    @endif

    <div class="hc-location-toolbar mb-4">
        <div class="small fw-bold text-uppercase text-muted">Browse by category</div>
        <div class="d-flex flex-wrap gap-2 mt-2">
        @foreach ($categories as $cat)
            <a href="{{ route('location.city.category', ['state' => $state->slug, 'city' => $city->slug, 'category' => $cat->slug]) }}"
               class="btn btn-sm {{ $category?->id === $cat->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $cat->name }}
            </a>
        @endforeach
        </div>
    </div>

    <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
        <div><div class="hc-kicker">Curated local listings</div><h2 class="h4 fw-bold mb-0">Businesses in {{ $city->name }}</h2></div>
        <span class="small text-muted d-none d-md-inline">{{ $businesses->total() }} results</span>
    </div>

    <div class="row g-4">
        @forelse ($businesses as $business)
            <div class="col-md-6 col-lg-4">
                @include('public.partials.business-card', ['business' => $business])
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-light border text-center py-4">No matching businesses found in {{ $city->name }}.</div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $businesses->links() }}
    </div>
</div>
@endsection
