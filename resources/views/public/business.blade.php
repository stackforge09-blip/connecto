@extends('layouts.app')

@section('title', $business->name.' | HelpConnect')
@section('body_class', 's-has-bar')

@php
    $publicSlug = $business->microsite_slug ?: $business->slug;
    $whatsappNumber = preg_replace('/\D+/', '', (string) ($business->whatsapp_number ?: $business->primary_phone));
    $whatsappUrl = 'https://wa.me/'.$whatsappNumber;
    $services = $isPremiumEntitled ? $business->services : collect();
    $products = $isPremiumEntitled ? $business->products : collect();

    $extras = $isPremiumEntitled ? \App\Support\MicrositeExtras::for($business) : null;

    // Premium pages can carry several photos of the business; a free listing only ever shows its cover.
    $photos = collect();
    if ($business->cover_image_path) $photos->push(['src' => Storage::url($business->cover_image_path), 'alt' => $business->name]);
    foreach ($extras['photos'] ?? [] as $photo) $photos->push(['src' => $photo['url'], 'alt' => 'Photo from '.$business->name]);
    foreach ($products->concat($services) as $item) {
        if ($item->image_path) $photos->push(['src' => Storage::url($item->image_path), 'alt' => $item->name.' at '.$business->name]);
    }
    $categoryPhoto = $photos->isEmpty()
        ? \App\Support\ListingPhoto::stock($business->primaryCategory?->icon_class, (int) $business->id, $business->primaryCategory?->slug)
        : null;

    $isVerified = $business->verification_status === \App\Enums\VerificationStatus::Verified;
    $callUrl = route('business.contact.track', [$publicSlug, 'call']);
    $chatUrl = route('business.contact.track', [$publicSlug, 'whatsapp']);
    $phone = preg_replace('/^\+91(\d{5})(\d{5})$/', '+91 $1 $2', (string) $business->primary_phone);

    // Owners often type the area, city or state into the street line, so drop repeated parts.
    $locality = $business->locality?->name;
    $address = trim(collect(explode(',', implode(',', [$business->address_line_1, $business->address_line_2, $locality, $business->city?->name, $business->state?->name])))
        ->map(fn ($part) => trim($part))->filter()->unique(fn ($part) => mb_strtolower($part))->implode(', ').' '.$business->pincode);
    $mapUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($business->name.', '.$address);
    $today = strtolower(now('Asia/Kolkata')->englishDayOfWeek);
@endphp

@section('content')
    {{-- A free listing is a plain directory entry. Premium is the business's own small website. --}}
    @include($isPremiumEntitled ? 'public.business.premium' : 'public.business.free')

<div class="s-biz-bar" id="biz-bar">
    @if ($isPremiumEntitled)
        <a class="s-biz-go" id="pick-go" href="#inquiry" hidden><span><b>0</b> added</span> Go to your inquiry <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    @endif
    <a class="s-btn s-btn-sun" href="{{ $callUrl }}" rel="nofollow"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a>
    <a class="s-btn s-btn-chat" href="{{ $chatUrl }}" rel="nofollow"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
</div>
@endsection

@push('scripts')
<script>
(() => {
    // Phones: show the contact bar once the buttons at the top are out of view.
    const bar = document.getElementById('biz-bar');
    new IntersectionObserver(([entry]) => bar.classList.toggle('is-visible', !entry.isIntersecting))
        .observe(document.getElementById('biz-actions'));
})();
</script>
@endpush
