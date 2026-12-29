@extends('layouts.app')

@section('content')
<div class="s-banner">
    <img src="{{ ($category ? \App\Support\ListingPhoto::stock($category->icon_class, 0, $category->slug) : null) ?? asset('images/home/city.webp') }}" alt="">
    <div class="s-wrap">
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
        <h1>{{ $category?->name ?? 'Local businesses' }} in <em>{{ $city->name }}</em>, {{ $state->name }}</h1>
        <p>{{ number_format($businesses->total()) }} {{ Str::plural('listing', $businesses->total()) }}@if ($city->std_code), STD code {{ $city->std_code }}@endif</p>
    </div>
</div>

<nav class="s-wrap s-tiles" aria-label="Browse by category">
    <a href="{{ route('location.city', ['state' => $state->slug, 'city' => $city->slug]) }}" @if (! $category) aria-current="true" @endif><span class="s-tile-all"><i class="bi bi-grid-fill" aria-hidden="true"></i></span>All</a>
    @foreach ($categories as $cat)
        @php $photo = \App\Support\ListingPhoto::stock($cat->icon_class); @endphp
        <a href="{{ route('location.city.category', ['state' => $state->slug, 'city' => $city->slug, 'category' => $cat->slug]) }}" @if ($category && in_array($cat->id, [$category->id, $category->parent_id], true)) aria-current="true" @endif>
            <span>@if ($photo)<img src="{{ $photo }}" alt="" decoding="async">@else<i class="bi {{ $cat->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>@endif</span>{{ $cat->name }}
        </a>
    @endforeach
</nav>

<div class="s-wrap s-listing">
    @include('public.partials.listing-toolbar', ['choice' => [
        'name' => 'locality',
        'label' => 'Area',
        'any' => 'All areas',
        'options' => $localities->mapWithKeys(fn ($locality) => [$locality->slug => $locality->name.($locality->pincode ? " ({$locality->pincode})" : '')]),
    ]])
    @php $narrowed = array_filter(request()->only(['locality', 'verified', 'premium'])) || $category; @endphp
    @include('public.partials.listing-results', [
        'emptyText' => 'Nothing in '.$city->name.' matches yet.',
        'resetUrl' => $narrowed ? route('location.city', ['state' => $state->slug, 'city' => $city->slug]) : route('search'),
        'resetText' => $narrowed ? 'See all in '.$city->name : 'See all businesses',
    ])
</div>
@endsection
