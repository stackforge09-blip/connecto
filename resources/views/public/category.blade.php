@extends('layouts.app')

@section('content')
<div class="bg-white border-bottom py-4">
    <div class="container">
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

        <h1 class="h2 fw-bold mb-1">
            <i class="bi {{ $category->icon_class ?: 'bi-shop' }} me-2 text-primary" aria-hidden="true"></i>{{ $category->name }}
        </h1>
        @if ($category->description)
            <p class="text-muted mb-0">{{ $category->description }}</p>
        @endif
    </div>
</div>

<div class="container py-4">
    @if ($children->isNotEmpty())
        <div class="mb-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-2">Subcategories</h2>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($children as $child)
                    <a href="{{ route('category.show', $child->slug) }}" class="btn btn-outline-primary btn-sm">
                        {{ $child->name }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('category.show', $category->slug) }}" class="card shadow-sm border-0 mb-4">
        <div class="card-body row g-2 align-items-center">
            <div class="col-md-4">
                <select name="city" class="form-select form-select-sm">
                    <option value="">All Major Cities</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->slug }}" @selected(($filters['city'] ?? '') === $city->slug)>{{ $city->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5 d-flex gap-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="cat-verified" name="verified" value="1" @checked(! empty($filters['verified']))>
                    <label class="form-check-label small" for="cat-verified">Verified</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="cat-premium" name="premium" value="1" @checked(! empty($filters['premium']))>
                    <label class="form-check-label small" for="cat-premium">Premium</label>
                </div>
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary btn-sm">Filter Category</button>
            </div>
        </div>
    </form>

    <div class="row g-3">
        @forelse ($businesses as $business)
            <div class="col-md-6 col-lg-4">
                @include('public.partials.business-card', ['business' => $business])
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-light border text-center py-4">No businesses listed in this category yet.</div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $businesses->links() }}
    </div>
</div>
@endsection
