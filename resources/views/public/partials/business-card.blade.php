@php
    $isPremium = $business->hasValidPaidEntitlement();
    $isVerified = $business->verification_status === \App\Enums\VerificationStatus::Verified;
    $coarseDistance = isset($business->distance_km) ? \App\Support\GeoDistance::formatCoarseDistance((float) $business->distance_km) : null;
    $place = collect([$business->locality?->name, $business->city?->name])->filter()->unique()->implode(', ');
@endphp

<article class="s-card">
    <div class="s-photo s-card-photo">
        @include('public.partials.listing-photo', ['business' => $business])
        @if ($isPremium)
            <span class="s-tag">Premium</span>
        @endif
    </div>
    <div class="s-card-body">
        <div class="s-card-top">
            <h3><a href="{{ route('business.public.show', $business->slug) }}">{{ $business->name }}</a>@if ($isVerified)&nbsp;<i class="bi bi-patch-check-fill s-verified" role="img" aria-label="Verified" title="Verified"></i>@endif</h3>
            @if ($business->total_reviews > 0)
                <span class="s-rating"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ number_format((float) $business->average_rating, 1) }} <small>({{ number_format($business->total_reviews) }}<span class="visually-hidden"> reviews</span>)</small></span>
            @else
                <span class="s-rating"><small>New</small></span>
            @endif
        </div>
        <p>{{ $business->primaryCategory?->name }}</p>
        <p>{{ $place }}@if ($business->pincode) {{ $business->pincode }}@endif @if ($coarseDistance)<strong class="s-distance">{{ $coarseDistance }}</strong>@endif</p>
        @if ($business->tagline)
            <p class="s-card-tagline">{{ $business->tagline }}</p>
        @endif
    </div>
</article>
