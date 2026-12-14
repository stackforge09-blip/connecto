@extends('layouts.app')

@section('title', 'Business Owner Dashboard - HelpConnect')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <h1 class="h3 fw-bold mb-1">Business Owner Dashboard</h1>
            <p class="text-muted small mb-0">Manage your local listings, plans, and customer inquiries.</p>
        </div>
        <a href="{{ route('business.onboarding.start') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Add Business Listing
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Your Businesses</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Business</th>
                        <th>Location</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($businesses as $business)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $business->name }}</div>
                                <div class="small text-muted">{{ $business->primaryCategory?->name }}</div>
                            </td>
                            <td class="small">{{ $business->city?->name }}, {{ $business->state?->name }}</td>
                            <td class="small">
                                {{ $business->activeSubscription?->membershipPlan?->name ?? 'None' }}
                            </td>
                            <td>
                                <span class="badge text-bg-secondary">{{ ucfirst(str_replace('_', ' ', $business->status->value)) }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('business.listings.show', $business) }}" class="btn btn-sm btn-outline-primary">View</a>
                                <a href="{{ route('business.listings.edit', $business) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <a href="{{ route('business.listings.inquiries', $business) }}" class="btn btn-sm btn-outline-dark">Inquiries</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No business listings created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
