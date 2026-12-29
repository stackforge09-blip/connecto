@php $photoUrl = \App\Support\ListingPhoto::forBusiness($business); @endphp
@if ($photoUrl)
    <img src="{{ $photoUrl }}" alt="" loading="lazy" decoding="async">
@else
    <i class="bi {{ $business->primaryCategory?->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>
@endif
