@extends('layouts.app')

@section('title', 'Business Owner Dashboard - HelpConnect')

@section('content')
<div class="container py-4">
    <section class="d-hero" aria-labelledby="dashboard-title">
        <div class="d-head">
            <div>
                <h1 id="dashboard-title">Hello, {{ Str::before(trim($user->name), ' ') }}</h1>
                <p>Here is how your listings are doing.</p>
            </div>
            <a href="{{ route('business.onboarding.start') }}" class="btn btn-warning"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add a business</a>
        </div>
        <div class="d-stats">
            <a class="d-stat" href="{{ route('business.dashboard', ['status' => 'published']) }}">
                <span class="d-stat-top">Live listings <i class="bi bi-shop" aria-hidden="true"></i></span>
                <strong>{{ number_format($stats['live']) }}</strong>
                <small>of {{ number_format($stats['total']) }} in total · View listings</small>
            </a>
            <a href="#business-list" @class(['d-stat', 'is-alert' => $stats['new_inquiries'] > 0])>
                <span class="d-stat-top">New inquiries <i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
                <strong>{{ number_format($stats['new_inquiries']) }}</strong>
                <small>{{ $stats['new_inquiries'] ? 'Waiting for your reply · View businesses' : 'All caught up · View businesses' }}</small>
            </a>
            <a class="d-stat" href="#business-list">
                <span class="d-stat-top">Calls <i class="bi bi-telephone" aria-hidden="true"></i></span>
                <strong>{{ number_format($stats['calls']) }}</strong>
                <small>Last 30 days · See per-business activity</small>
            </a>
            <a class="d-stat" href="#business-list">
                <span class="d-stat-top">WhatsApp <i class="bi bi-whatsapp" aria-hidden="true"></i></span>
                <strong>{{ number_format($stats['whatsapp']) }}</strong>
                <small>Last 30 days · See per-business activity</small>
            </a>
        </div>
    </section>

    <div class="d-head" id="business-list">
        <h2>Your businesses</h2>
        @if ($stats['total'] > 0)
            <form method="GET" class="d-filter" role="search">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Find by name" aria-label="Find a business by name">
                <select name="status" class="form-select" aria-label="Status">
                    <option value="">Any status</option>
                    @foreach (\App\Enums\BusinessStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ ucfirst(str_replace('_', ' ', $status->value)) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">Find</button>
            </form>
        @endif
    </div>

    <div class="d-list">
        @forelse ($businesses as $business)
            @php $plan = $business->activeSubscription?->membershipPlan; @endphp
            <article class="d-listing">
                <div class="s-photo">@include('public.partials.listing-photo', ['business' => $business])</div>
                <div class="d-listing-copy">
                    <h3><a href="{{ route('business.listings.show', $business) }}">{{ $business->name }}</a></h3>
                    <p>{{ collect([$business->primaryCategory?->name, $business->city?->name])->filter()->implode(', ') }}</p>
                    <div class="d-listing-tags">
                        @include('layouts.status', ['value' => $business->status->value])
                        @if ($plan)<span @class(['d-plan', 'is-paid' => $plan->is_paid])>{{ $plan->name }}</span>@endif
                    </div>
                    <div class="d-contact-metrics" aria-label="Contact activity in the last 30 days">
                        <span><i class="bi bi-telephone" aria-hidden="true"></i> {{ number_format($business->calls_30d_count) }} calls</span>
                        <span><i class="bi bi-whatsapp" aria-hidden="true"></i> {{ number_format($business->whatsapp_30d_count) }} WhatsApp</span>
                    </div>
                </div>
                <a class="d-count" href="{{ route('business.listings.inquiries', $business) }}"><strong>{{ number_format($business->inquiries_count) }}</strong><small>{{ Str::plural('inquiry', $business->inquiries_count) }}</small></a>
                <div class="d-actions">
                    <a href="{{ route('business.listings.show', $business) }}" class="btn btn-sm btn-primary" aria-label="Manage {{ $business->name }}">Manage</a>
                    <a href="{{ route('business.listings.edit', $business) }}" class="btn btn-sm btn-outline-secondary" aria-label="Edit {{ $business->name }}">Edit</a>
                </div>
            </article>
        @empty
            <div class="s-empty bg-white">
                @if ($stats['total'] > 0)
                    <h3>No businesses match</h3>
                    <p>Try another name or status.</p>
                    <a href="{{ route('business.dashboard') }}" class="s-btn">Show all</a>
                @else
                    <h3>Add your first business</h3>
                    <p>It takes a few minutes, and you can save and come back later.</p>
                    <a href="{{ route('business.onboarding.start') }}" class="s-btn">Add a business</a>
                @endif
            </div>
        @endforelse
    </div>
    <div class="s-pages">{{ $businesses->links() }}</div>
</div>
@endsection
