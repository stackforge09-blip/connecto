@extends('layouts.app')

@section('title', $business->name.' - HelpConnect')

@section('content')
<div class="container py-4">
    <div class="d-head">
        <div>
            <h1>{{ $business->name }}</h1>
            @if ($business->tagline)<p>{{ $business->tagline }}</p>@endif
            <div class="d-listing-tags">
                @include('layouts.status', ['value' => $business->status->value])
                <span @class(['d-plan', 'is-paid' => $business->activeSubscription?->membershipPlan?->is_paid])>{{ $business->activeSubscription?->membershipPlan?->name ?? 'No plan' }}</span>
            </div>
        </div>
        <div class="d-actions">
            <a href="{{ route('business.listings.edit', $business) }}" class="btn btn-primary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
            @if ($business->hasValidPaidEntitlement())
                <a href="{{ route('business.microsite.index', $business) }}" class="btn btn-warning">Manage Microsite</a>
            @elseif (auth()->id() === $business->owner_id)
                <form method="POST" action="{{ route('business.listings.membership.renew', $business) }}">@csrf<button class="btn btn-warning"><i class="bi bi-gem me-1" aria-hidden="true"></i>Upgrade to Premium, ₹{{ number_format(config('helpconnect.membership.plans.premium_annual.price_paise', 9900) / 100) }} a year</button></form>
            @endif
            @if ($business->status === \App\Enums\BusinessStatus::Published)
                <a href="{{ route('business.public.show', $business->slug) }}" class="btn btn-outline-secondary">See public page</a>
            @endif
        </div>
    </div>

    <div class="s-photo d-cover">@include('public.partials.listing-photo', ['business' => $business])</div>

    <div class="d-two">
        <section class="card">
            <h2 class="card-header">Listing details</h2>
            <div class="card-body">
                <dl class="d-facts">
                    <div><dt>Category</dt><dd>{{ $business->primaryCategory?->name ?? '—' }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $business->primary_phone }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $business->address_line_1 }}, {{ $business->city?->name }}, {{ $business->state?->name }} {{ $business->pincode }}</dd></div>
                    @if ($business->description)<div><dt>Description</dt><dd>{{ $business->description }}</dd></div>@endif
                </dl>
            </div>
        </section>
        <section class="card">
            <h2 class="card-header">Inquiries ({{ number_format($business->inquiries->count()) }})</h2>
            <div class="card-body">
                @forelse ($business->inquiries->sortByDesc('created_at')->take(4) as $inquiry)
                    <div class="d-lead"><strong>{{ $inquiry->sender_name }}</strong><small>{{ Str::limit($inquiry->message, 70) }}</small></div>
                @empty
                    <p class="text-muted">Messages from customers will appear here.</p>
                @endforelse
                <a href="{{ route('business.listings.inquiries', $business) }}" class="btn btn-outline-secondary w-100 mt-3">Open inquiries</a>
            </div>
        </section>
    </div>
</div>
@endsection
