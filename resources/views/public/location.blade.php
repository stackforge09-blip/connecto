@extends('layouts.app')

@section('content')
<div class="bg-white border-bottom py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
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

        <h1 class="h2 fw-bold mb-1">
            {{ $category ? "{$category->name} in {$city->name}" : "Local Businesses in {$city->name}" }}, {{ $state->name }}
        </h1>
        <p class="text-muted small mb-0">
            {{ $businesses->total() }} verified &amp; local {{ Str::plural('listing', $businesses->total()) }}
            @if ($city->std_code) &middot; STD Code: {{ $city->std_code }} @endif
        </p>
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

    <div class="mb-4 d-flex flex-wrap gap-2">
        @foreach ($categories as $cat)
            <a href="{{ route('location.city.category', ['state' => $state->slug, 'city' => $city->slug, 'category' => $cat->slug]) }}"
               class="btn btn-sm {{ $category?->id === $cat->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </div>

    <div class="row g-3">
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
