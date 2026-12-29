@php
    $isPremium = $business->hasValidPaidEntitlement();
    $isVerified = $business->verification_status === \App\Enums\VerificationStatus::Verified;
    $distance = isset($business->distance_km) ? \App\Support\GeoDistance::formatCoarseDistance((float) $business->distance_km) : null;
    $place = collect([$business->locality?->name, $business->city?->name])->filter()->unique()->implode(', ');
@endphp
<article class="s-find-row {{ $isPremium ? 'is-premium' : '' }}">
    <div class="s-photo">
        @include('public.partials.listing-photo', ['business' => $business])
        @if ($isPremium)
            <span class="s-tag">Premium</span>
        @endif
    </div>
    <div class="s-find-body">
        <h3><a href="{{ route('business.public.show', $business->slug) }}">{{ $business->name }}</a>@if ($isVerified)&nbsp;<i class="bi bi-patch-check-fill s-verified" role="img" aria-label="Verified" title="Verified"></i>@endif</h3>
        <p class="s-find-meta">
            @if ($business->total_reviews > 0)
                <span class="s-score"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ number_format((float) $business->average_rating, 1) }}</span>
                <span>{{ number_format($business->total_reviews) }} {{ Str::plural('review', $business->total_reviews) }}</span>
            @else
                <span>No reviews yet</span>
            @endif
            <span>{{ $business->primaryCategory?->name }}</span>
        </p>
        <p><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $place }}@if ($business->pincode) {{ $business->pincode }}@endif @if ($distance)<strong class="s-distance">{{ $distance }}</strong>@endif</p>
        @if ($business->tagline)
            <p class="s-find-line">{{ $business->tagline }}</p>
        @endif
        @php $offers = $business->services->where('is_available', true)->take(2); @endphp
        @if ($offers->isNotEmpty())
            <ul class="s-offers">
                @foreach ($offers as $service)
                    <li>{{ $service->name }} <strong>{{ $service->formattedPrice() }}</strong></li>
                @endforeach
            </ul>
        @endif
    </div>
    @if ($business->primary_phone)
        <div class="s-find-actions">
            <a class="s-btn" href="{{ route('business.contact.track', [$business->slug, 'call']) }}" rel="nofollow" aria-label="Call {{ $business->name }}"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a>
            <a class="s-btn s-btn-chat" href="{{ route('business.contact.track', [$business->slug, 'whatsapp']) }}" rel="nofollow" aria-label="WhatsApp {{ $business->name }}"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
        </div>
    @endif
</article>
