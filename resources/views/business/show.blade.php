@extends('layouts.app')

@section('title', $business->name.' - HelpConnect')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 fw-bold mb-0">{{ $business->name }}</h1>
            <p class="text-muted small mb-0">{{ $business->tagline }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('business.listings.edit', $business) }}" class="btn btn-outline-primary btn-sm">Edit</a>
            @if($business->hasValidPaidEntitlement())<a href="{{ route('business.microsite.index', $business) }}" class="btn btn-warning btn-sm">Manage Microsite</a>@endif
            <a href="{{ route('business.listings.inquiries', $business) }}" class="btn btn-outline-dark btn-sm">Inquiries ({{ $business->inquiries->count() }})</a>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <p class="mb-2"><strong>Category:</strong> {{ $business->primaryCategory?->name }}</p>
            <p class="mb-2"><strong>Phone:</strong> {{ $business->primary_phone }}</p>
            <p class="mb-2"><strong>Address:</strong> {{ $business->address_line_1 }}, {{ $business->city?->name }}, {{ $business->state?->name }} - {{ $business->pincode }}</p>
            <p class="mb-0"><strong>Current Plan:</strong> {{ $business->activeSubscription?->membershipPlan?->name ?? 'None' }}</p>
        </div>
    </div>
</div>
@endsection
