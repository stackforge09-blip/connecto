@extends('layouts.app')

@section('content')
@php $photo = \App\Support\ListingPhoto::stock($category->icon_class, 0, $category->slug); @endphp
<div @class(['s-banner', 's-banner-plain' => ! $photo])>
    @if ($photo)
        <img src="{{ $photo }}" alt="">
    @endif
    <div class="s-wrap">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                @foreach ($ancestors as $ancestor)
                    <li class="breadcrumb-item">
                        <a href="{{ route('category.show', $ancestor->slug) }}">{{ $ancestor->name }}</a>
                    </li>
                @endforeach
                <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
            </ol>
        </nav>

        <h1>{{ $category->name }}</h1>
        @if ($category->description)
            <p>{{ $category->description }}</p>
        @endif
    </div>
</div>

<div class="s-wrap s-listing">
    @if ($children->isNotEmpty())
        <nav class="s-chips" aria-label="Subcategories">
            @foreach ($children as $child)
                <a href="{{ route('category.show', $child->slug) }}">{{ $child->name }}</a>
            @endforeach
        </nav>
    @endif

    @include('public.partials.listing-toolbar', ['choice' => [
        'name' => 'city',
        'label' => 'City',
        'any' => 'All major cities',
        'options' => $cities->pluck('name', 'slug'),
    ]])
    @include('public.partials.listing-results', [
        'emptyText' => 'Nothing in '.$category->name.' matches these filters yet.',
        'resetUrl' => array_filter(request()->only(['city', 'verified', 'premium'])) ? url()->current() : route('search'),
        'resetText' => array_filter(request()->only(['city', 'verified', 'premium'])) ? 'Clear filters' : 'See all businesses',
    ])
</div>
@endsection
