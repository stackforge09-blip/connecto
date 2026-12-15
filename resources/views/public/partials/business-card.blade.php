@php
    $isPremium = $business->hasValidPaidEntitlement();
    $isVerified = $business->verification_status === \App\Enums\VerificationStatus::Verified;
    $coarseDistance = isset($business->distance_km) ? \App\Support\GeoDistance::formatCoarseDistance((float) $business->distance_km) : null;
    $listingImagePath = $business->cover_image_path ?: $business->logo_path;
    $listingImageUrl = $listingImagePath ? \Illuminate\Support\Facades\Storage::url($listingImagePath) : null;
@endphp

<article class="card h-100 shadow-sm border-0 hc-directory-card">
    <div class="hc-directory-card-image {{ $listingImageUrl ? '' : 'hc-directory-card-image-fallback' }}">
        @if ($listingImageUrl)
            <img src="{{ $listingImageUrl }}" alt="{{ $business->name }}" loading="lazy">
        @else
            <i class="bi bi-buildings-fill" aria-hidden="true"></i>
        @endif
        <span class="hc-directory-card-image-label"><i class="bi bi-geo-alt-fill me-1" aria-hidden="true"></i>{{ $business->city?->name }}</span>
    </div>
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
                <h3 class="h5 card-title fw-bold mb-1">
                    <a href="{{ route('business.public.show', $business->slug) }}" class="text-decoration-none text-dark stretched-link">
                        {{ $business->name }}
                    </a>
                </h3>
                @if ($business->primaryCategory)
                    <span class="badge text-bg-light border text-secondary">
                        <i class="bi {{ $business->primaryCategory->icon_class ?: 'bi-shop' }} me-1" aria-hidden="true"></i>{{ $business->primaryCategory->name }}
                    </span>
                @endif
            </div>
            <div class="d-flex flex-column align-items-end gap-1">
                @if ($isPremium)
                    <span class="badge text-bg-warning text-dark">
                        <i class="bi bi-star-fill me-1" aria-hidden="true"></i>Premium
                    </span>
                @endif
                @if ($isVerified)
                    <span class="badge text-bg-success">
                        <i class="bi bi-patch-check-fill me-1" aria-hidden="true"></i>Verified
                    </span>
                @endif
            </div>
        </div>

        @if ($business->tagline)
            <p class="card-text small text-muted mb-2">{{ $business->tagline }}</p>
        @endif

        <p class="small text-secondary mb-2">
            <i class="bi bi-geo-alt me-1 text-primary" aria-hidden="true"></i>
            {{ $business->locality ? $business->locality->name.', ' : '' }}{{ $business->city?->name }}{{ $business->state ? ', '.$business->state->name : '' }} - {{ $business->pincode }}
            @if ($coarseDistance)
                <span class="badge text-bg-info ms-1">{{ $coarseDistance }}</span>
            @endif
        </p>

        @if ($business->services->isNotEmpty())
            <div class="mb-2 d-flex flex-wrap gap-1">
                @foreach ($business->services->take(2) as $service)
                    <span class="badge rounded-pill text-bg-light border text-dark fw-normal">{{ $service->name }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center small">
            <span class="text-dark fw-medium">
                <i class="bi bi-telephone me-1 text-success" aria-hidden="true"></i>{{ $business->primary_phone }}
            </span>
            @if ($business->total_reviews > 0)
                <span class="text-warning fw-semibold">
                    <i class="bi bi-star-fill me-1" aria-hidden="true"></i>{{ number_format((float) $business->average_rating, 1) }} ({{ $business->total_reviews }})
                </span>
            @else
                <span class="text-muted">New listing</span>
            @endif
        </div>
    </div>
</article>
