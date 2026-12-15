@extends('layouts.app')

@section('title', $business->name.' | HelpConnect')

@php
    $publicSlug = $business->microsite_slug ?: $business->slug;
    $whatsappNumber = preg_replace('/\D+/', '', (string) ($business->whatsapp_number ?: $business->primary_phone));
    $whatsappUrl = 'https://wa.me/'.$whatsappNumber;
    $gallery = collect();
    if ($business->cover_image_path) $gallery->push(['src' => Storage::url($business->cover_image_path), 'alt' => $business->name.' cover image']);
    if ($business->logo_path) $gallery->push(['src' => Storage::url($business->logo_path), 'alt' => $business->name.' logo']);
    if ($isPremiumEntitled) {
        foreach ($business->products as $product) {
            if ($product->image_path) $gallery->push(['src' => Storage::url($product->image_path), 'alt' => $product->name.' at '.$business->name]);
        }
        foreach ($business->services as $service) {
            if ($service->image_path) $gallery->push(['src' => Storage::url($service->image_path), 'alt' => $service->name.' at '.$business->name]);
        }
    }
@endphp

@push('styles')
<style>
    .hc-profile { background:#f6f9fd; color:#142b45; }
    .hc-profile-hero { background:#fff; border-bottom:1px solid #e5edf6; }
    .hc-profile-cover { min-height:180px; border-radius:20px; background:linear-gradient(120deg,#073b78,#1769aa); background-position:center; background-size:cover; box-shadow:0 18px 45px rgba(7,59,120,.14); }
    .hc-profile-logo { width:88px; height:88px; object-fit:cover; border:5px solid #fff; border-radius:22px; background:#f3f7fc; box-shadow:0 10px 25px rgba(20,43,69,.14); }
    .hc-profile-logo-fallback { display:grid; place-items:center; color:#073b78; font-size:2rem; font-weight:800; }
    .hc-profile-card { border:1px solid #e1eaf4; border-radius:16px; background:#fff; box-shadow:0 10px 28px rgba(20,43,69,.055); }
    .hc-profile-card .card-header { border-bottom:1px solid #edf2f7; border-radius:16px 16px 0 0; background:#fff; color:#142b45; font-weight:800; }
    .hc-profile-eyebrow { color:#1769aa; font-size:.72rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
    .hc-profile-title { color:#142b45; font-size:clamp(1.85rem,4vw,3rem); font-weight:800; letter-spacing:-.055em; }
    .hc-profile-badge { border:1px solid #f2d26d; border-radius:999px; background:#fff8dc; color:#745500; font-size:.72rem; font-weight:800; padding:.45rem .7rem; }
    .hc-profile-actions .btn { border-radius:10px; font-weight:700; }
    .hc-profile-action-primary { background:#1769aa; border-color:#1769aa; color:#fff; }
    .hc-profile-action-primary:hover { background:#073b78; border-color:#073b78; color:#fff; }
    .hc-profile-action-whatsapp { background:#168c52; border-color:#168c52; color:#fff; }
    .hc-profile-action-whatsapp:hover { background:#0d6c3d; border-color:#0d6c3d; color:#fff; }
    .hc-profile-qr { border:1px solid #dce7f2; border-radius:14px; background:#f8fbff; }
    .hc-profile-qr img { width:148px; height:148px; background:#fff; border:8px solid #fff; border-radius:12px; box-shadow:0 7px 20px rgba(20,43,69,.1); }
    .hc-profile-gallery { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.7rem; }
    .hc-profile-gallery img { width:100%; height:150px; object-fit:cover; border-radius:12px; }
    .hc-profile-gallery img:first-child { grid-column:span 2; height:230px; }
    .hc-jd-gallery { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(0,1fr) minmax(0,1fr); gap:.65rem; height:300px; }
    .hc-jd-gallery-tile { position:relative; display:flex; min-width:0; overflow:hidden; align-items:center; justify-content:center; border-radius:14px; background:linear-gradient(135deg,#0b4c92,#1769aa); color:#fff; }
    .hc-jd-gallery-tile:first-child { grid-row:span 2; }
    .hc-jd-gallery-tile img { width:100%; height:100%; object-fit:cover; }
    .hc-jd-gallery-tile:after { content:''; position:absolute; inset:0; background:linear-gradient(180deg,transparent 45%,rgba(7,35,72,.62)); pointer-events:none; }
    .hc-jd-gallery-tile span { position:absolute; z-index:1; bottom:1rem; left:1rem; font-size:.8rem; font-weight:700; }
    .hc-jd-gallery-placeholder { background:linear-gradient(135deg,#0a376d,#1769aa 60%,#2e79b4); }
    .hc-jd-gallery-placeholder i { opacity:.35; font-size:3rem; }
    .hc-jd-nav { position:sticky; top:0; z-index:10; border-bottom:1px solid #e1eaf4; background:rgba(255,255,255,.96); backdrop-filter:blur(12px); }
    .hc-jd-nav a { display:inline-flex; align-items:center; min-height:54px; border-bottom:2px solid transparent; color:#53677d; font-size:.84rem; font-weight:700; text-decoration:none; }
    .hc-jd-nav a:hover { border-color:#1769aa; color:#1769aa; }
    .hc-jd-rating { display:inline-flex; align-items:center; gap:.35rem; color:#142b45; font-size:.88rem; font-weight:800; }
    .hc-jd-rating strong { border-radius:6px; background:#168c52; color:#fff; padding:.35rem .48rem; }
    .hc-jd-info-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.85rem; }
    .hc-jd-info-item { border:1px solid #e7eef6; border-radius:12px; background:#fbfdff; padding:.85rem; }
    .hc-jd-info-item small { display:block; color:#7c8da1; font-size:.7rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
    .hc-jd-info-item span { display:block; margin-top:.25rem; color:#142b45; font-size:.88rem; font-weight:700; }
    .hc-jd-section-title { display:flex; align-items:center; justify-content:space-between; gap:1rem; }
    .hc-premium-band { border:1px solid #f1d56b; border-radius:14px; background:linear-gradient(120deg,#fff9dc,#fff); }
    .hc-detail-list { display:grid; gap:.8rem; }
    .hc-detail-row { display:flex; gap:.7rem; align-items:flex-start; color:#53677d; font-size:.88rem; }
    .hc-detail-row i { flex:none; color:#1769aa; font-size:1.05rem; }
    .hc-social-link { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:10px; background:#edf4fc; color:#1769aa; text-decoration:none; }
    @media(max-width:575px) { .hc-profile-cover { min-height:145px; } .hc-profile-gallery img:first-child { height:180px; } .hc-profile-gallery img { height:115px; } .hc-profile-logo { width:72px; height:72px; } .hc-jd-gallery { height:220px; gap:.4rem; } .hc-jd-gallery-tile span { bottom:.6rem; left:.6rem; font-size:.68rem; } .hc-jd-info-grid { grid-template-columns:1fr; } }
</style>
@endpush

@section('content')
<main class="hc-profile">
    <section class="hc-profile-hero py-4 py-lg-5">
        <div class="container">
            <nav aria-label="Breadcrumb" class="mb-3"><ol class="breadcrumb small mb-0"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>@if($business->city)<li class="breadcrumb-item"><a href="{{ route('location.city', ['state' => $business->state->slug, 'city' => $business->city->slug]) }}">{{ $business->city->name }}</a></li>@endif<li class="breadcrumb-item active" aria-current="page">{{ $business->name }}</li></ol></nav>
            <div class="hc-jd-gallery mb-4" aria-label="{{ $business->name }} photos">
                @forelse($gallery->take(3) as $image)<div class="hc-jd-gallery-tile"><img src="{{ $image['src'] }}" alt="{{ $image['alt'] }}" loading="lazy"><span>{{ $loop->first ? 'Business photos' : 'View photo' }}</span></div>@empty
                    <div class="hc-jd-gallery-tile hc-jd-gallery-placeholder"><i class="bi bi-buildings-fill" aria-hidden="true"></i><span>Business photos</span></div><div class="hc-jd-gallery-tile hc-jd-gallery-placeholder"><i class="bi bi-camera" aria-hidden="true"></i><span>Photos coming soon</span></div><div class="hc-jd-gallery-tile hc-jd-gallery-placeholder"><i class="bi bi-image" aria-hidden="true"></i><span>HelpConnect listing</span></div>
                @endforelse
            </div>
            <div class="row align-items-end g-4">
                <div class="col-lg-8"><div class="d-flex align-items-center gap-3"><div class="hc-profile-logo {{ $business->logo_path ? '' : 'hc-profile-logo-fallback' }}">@if($business->logo_path)<img src="{{ Storage::url($business->logo_path) }}" alt="{{ $business->name }} logo" class="hc-profile-logo">@else<i class="bi bi-buildings-fill" aria-hidden="true"></i>@endif</div><div><div class="hc-profile-eyebrow mb-1">{{ $business->primaryCategory?->name ?: 'Local business' }}</div><h1 class="hc-profile-title mb-2">{{ $business->name }}</h1><div class="d-flex flex-wrap align-items-center gap-2">@if($business->total_reviews > 0)<span class="hc-jd-rating"><strong>{{ number_format((float) $business->average_rating, 1) }}</strong><i class="bi bi-star-fill text-warning"></i>{{ number_format($business->total_reviews) }} Ratings</span>@endif @if($business->verification_status === \App\Enums\VerificationStatus::Verified)<span class="badge text-bg-success"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>@endif @if($isPremiumEntitled)<span class="hc-profile-badge"><i class="bi bi-stars me-1"></i>Premium storefront</span>@endif</div></div></div>@if($business->tagline)<p class="lead text-muted mt-3 mb-0">{{ $business->tagline }}</p>@endif</div>
                <div class="col-lg-4"><div class="hc-profile-actions d-flex flex-wrap justify-content-lg-end gap-2"><a class="btn hc-profile-action-primary" href="{{ route('business.contact.track', [$publicSlug, 'call']) }}"><i class="bi bi-telephone me-1"></i>Call business</a><a class="btn hc-profile-action-whatsapp" href="{{ route('business.contact.track', [$publicSlug, 'whatsapp']) }}"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a></div><div class="small text-muted text-lg-end mt-2">Actions open your phone or WhatsApp app.</div></div>
            </div>
        </div>
    </section>

    <nav class="hc-jd-nav" aria-label="Listing sections"><div class="container d-flex gap-4 overflow-auto"><a href="#overview">Overview</a>@if($isPremiumEntitled)<a href="#services">Services & products</a>@endif<a href="#quick-info">Quick information</a><a href="#contact">Contact</a><a href="#whatsapp">WhatsApp</a></div></nav>

    <div class="container py-4 py-lg-5"><div class="row g-4">
        <div class="col-lg-8">
            @if($isPremiumEntitled && $gallery->isNotEmpty())<section class="hc-profile-card p-3 p-md-4 mb-4"><div class="d-flex align-items-center justify-content-between mb-3"><h2 class="h5 mb-0">Gallery</h2><span class="hc-profile-badge">Premium showcase</span></div><div class="hc-profile-gallery">@foreach($gallery as $image)<img src="{{ $image['src'] }}" alt="{{ $image['alt'] }}" loading="lazy">@endforeach</div></section>@elseif(!$business->cover_image_path && !$business->logo_path)<section class="hc-profile-card p-4 mb-4"><div class="hc-profile-logo hc-profile-logo-fallback"><i class="bi bi-buildings-fill" aria-hidden="true"></i></div></section>@endif
            <section class="hc-profile-card mb-4" id="overview"><div class="card-header p-4"><div class="hc-jd-section-title"><h2 class="h5 mb-0">About {{ $business->name }}</h2><span class="small text-muted">Overview</span></div></div><div class="card-body p-4"><p class="mb-0">{{ $business->description ?: 'Local business listed on HelpConnect.' }}</p></div></section>
            @if($isPremiumEntitled && ($business->services->isNotEmpty() || $business->products->isNotEmpty()))<section class="hc-premium-band p-3 p-md-4 mb-4" id="services"><div class="d-flex align-items-center gap-2 mb-3"><i class="bi bi-stars text-warning fs-5"></i><h2 class="h5 mb-0">Services & products</h2></div>@if($business->services->isNotEmpty())<div class="row g-3">@foreach($business->services as $service)<div class="col-md-6"><div class="hc-profile-card h-100 p-3"><div class="fw-bold">{{ $service->name }}</div><div class="small text-muted mt-1">{{ $service->short_description }}</div><span class="badge text-bg-primary mt-3">{{ $service->formattedPrice() }}</span></div></div>@endforeach</div>@endif @if($business->products->isNotEmpty())<div class="row g-3 mt-1">@foreach($business->products as $product)<div class="col-md-6"><div class="hc-profile-card h-100 p-3"><div class="fw-bold">{{ $product->name }}</div><div class="small text-muted mt-1">{{ $product->short_description }}</div><span class="badge text-bg-success mt-3">{{ $product->formattedPrice() }} @if($product->unit)/ {{ $product->unit }}@endif</span></div></div>@endforeach</div>@endif</section>@endif
            <section class="hc-profile-card p-4 mb-4" id="quick-info"><div class="hc-jd-section-title mb-3"><h2 class="h5 mb-0">Quick information</h2><span class="small text-muted">At a glance</span></div><div class="hc-jd-info-grid"><div class="hc-jd-info-item"><small>Category</small><span>{{ $business->primaryCategory?->name ?: 'Local business' }}</span></div><div class="hc-jd-info-item"><small>Location</small><span>{{ $business->city?->name }}, {{ $business->state?->name }}</span></div>@if($business->established_year)<div class="hc-jd-info-item"><small>Established</small><span>{{ $business->established_year }}</span></div>@endif<div class="hc-jd-info-item"><small>Listing type</small><span>{{ $isPremiumEntitled ? 'Premium storefront' : 'Standard listing' }}</span></div></div></section>
            @if($isPremiumEntitled)<section class="hc-profile-card p-4 mb-4"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Send an inquiry</h2><span class="small text-muted">Private & direct</span></div><form method="POST" action="{{ route('business.inquiries.store', $publicSlug) }}">@csrf<div class="d-none"><label>Website</label><input name="website" tabindex="-1" autocomplete="off"></div><input type="hidden" name="source_url" value="{{ url()->current() }}"><div class="row g-3"><div class="col-md-6"><label class="form-label" for="sender_name">Your name</label><input id="sender_name" name="sender_name" class="form-control" value="{{ old('sender_name') }}" required></div><div class="col-md-6"><label class="form-label" for="sender_phone">Indian mobile number</label><input id="sender_phone" name="sender_phone" class="form-control" value="{{ old('sender_phone') }}" required></div><div class="col-12"><label class="form-label" for="sender_email">Email <span class="text-muted">(optional)</span></label><input id="sender_email" name="sender_email" type="email" class="form-control" value="{{ old('sender_email') }}"></div><div class="col-12"><label class="form-label" for="subject">Subject</label><input id="subject" name="subject" class="form-control" value="{{ old('subject') }}" required></div><div class="col-12"><label class="form-label" for="message">Message</label><textarea id="message" name="message" class="form-control" rows="4" required>{{ old('message') }}</textarea></div><div class="col-md-6"><label class="form-label" for="preferred_contact_method">Preferred contact</label><select id="preferred_contact_method" name="preferred_contact_method" class="form-select" required><option value="">Choose one</option><option value="phone">Phone</option><option value="whatsapp">WhatsApp</option><option value="email">Email</option></select></div><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="consent" value="1" id="inquiry-consent" required><label class="form-check-label small" for="inquiry-consent">I consent to this business receiving my details to respond to this inquiry.</label></div></div><div class="col-12"><button class="btn btn-primary">Send inquiry</button></div></div></form></section>@endif
        </div>
        <aside class="col-lg-4">
            <section class="hc-profile-card p-4 mb-4" id="contact"><h2 class="h5 mb-3">Contact & location</h2><div class="hc-detail-list"><div class="hc-detail-row"><i class="bi bi-geo-alt-fill"></i><span>{{ $business->address_line_1 }}{{ $business->address_line_2 ? ', '.$business->address_line_2 : '' }}{{ $business->locality ? ', '.$business->locality->name : '' }}, {{ $business->city?->name }}, {{ $business->state?->name }} – {{ $business->pincode }}</span></div><div class="hc-detail-row"><i class="bi bi-telephone-fill"></i><a href="{{ route('business.contact.track', [$publicSlug, 'call']) }}">{{ $business->primary_phone }}</a></div>@if($business->email)<div class="hc-detail-row"><i class="bi bi-envelope-fill"></i><a href="mailto:{{ $business->email }}">{{ $business->email }}</a></div>@endif @if($business->website_url)<div class="hc-detail-row"><i class="bi bi-globe2"></i><a href="{{ $business->website_url }}" target="_blank" rel="noopener noreferrer">Visit website</a></div>@endif</div>@if($business->total_reviews > 0)<div class="mt-3 pt-3 border-top"><span class="badge text-bg-dark"><i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float) $business->average_rating, 1) }} · {{ $business->total_reviews }} reviews</span></div>@endif</section>
            <section class="hc-profile-qr p-4 mb-4 text-center" id="whatsapp"><div class="hc-profile-eyebrow mb-2">Quick connection</div><h2 class="h5 mb-2">Chat on WhatsApp</h2><p class="small text-muted mb-3">Scan to start a WhatsApp conversation with {{ $business->name }}.</p><img src="{{ $upiQrService->imageUrl($whatsappUrl) }}" alt="QR code to chat with {{ $business->name }} on WhatsApp" loading="lazy"><div class="mt-3"><a class="btn btn-sm hc-profile-action-whatsapp" href="{{ route('business.contact.track', [$publicSlug, 'whatsapp']) }}"><i class="bi bi-whatsapp me-1"></i>Open WhatsApp</a></div></section>
            @if($isPremiumEntitled && $business->business_hours)<section class="hc-profile-card p-4 mb-4"><h2 class="h5 mb-3">Business hours</h2><div class="small">@foreach($business->business_hours as $day => $hours)<div class="d-flex justify-content-between gap-2 py-1"><span class="text-muted">{{ ucfirst(str_replace('_',' ', $day)) }}</span><span class="fw-semibold text-end">{{ $hours }}</span></div>@endforeach</div></section>@endif
            @if($isPremiumEntitled && ($business->upi_id || $upiQr))<section class="hc-profile-card p-4 mb-4"><h2 class="h5 mb-2">UPI payment QR code</h2><p class="small text-muted mb-3">{{ $business->upi_display_name ?: $business->name }} · <code>{{ $business->upi_id }}</code></p>@if($upiQr)<img src="{{ $upiQrService->imageUrl($upiQr->upi_uri) }}" alt="UPI payment QR code for {{ $business->name }}" width="180" height="180" class="img-fluid rounded border"><p class="small text-muted mt-2 mb-0">Scan to open your UPI app. This QR code does not prove that a payment succeeded.</p>@else<div class="small text-muted">UPI details are configured and will be available for payment QR generation.</div>@endif</section>@endif
            <section class="hc-profile-card p-4"><h2 class="h5 mb-3">{{ $isPremiumEntitled ? 'Premium storefront' : 'HelpConnect listing' }}</h2><p class="small text-muted mb-3">{{ $isPremiumEntitled ? 'A richer digital presence with services, products and direct inquiries.' : 'Essential business details, location and direct WhatsApp connection.' }}</p>@if($isPremiumEntitled)<a class="btn btn-outline-primary btn-sm" href="{{ route('business.card', $publicSlug) }}"><i class="bi bi-person-vcard me-1"></i>Download digital card</a>@endif</section>
        </aside>
    </div></div>
</main>
@endsection
