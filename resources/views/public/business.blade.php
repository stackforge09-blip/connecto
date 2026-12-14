@extends('layouts.app')

@section('content')
<div class="bg-white border-bottom py-4">
    <div class="container">
        @if ($isPremiumEntitled && $business->cover_image_path)
            <div class="rounded-4 overflow-hidden mb-4" style="height:220px;background:linear-gradient(90deg,rgba(7,59,120,.82),rgba(23,105,170,.25)),url('{{ Storage::url($business->cover_image_path) }}') center/cover"></div>
        @endif
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                @if ($business->state && $business->city)
                    <li class="breadcrumb-item">
                        <a href="{{ route('location.city', ['state' => $business->state->slug, 'city' => $business->city->slug]) }}">{{ $business->city->name }}</a>
                    </li>
                @endif
                @if ($business->primaryCategory)
                    <li class="breadcrumb-item">
                        <a href="{{ route('category.show', $business->primaryCategory->slug) }}">{{ $business->primaryCategory->name }}</a>
                    </li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ $business->name }}</li>
            </ol>
        </nav>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    @if ($isPremiumEntitled && $business->logo_path)<img src="{{ Storage::url($business->logo_path) }}" alt="{{ $business->name }} logo" class="rounded-3 me-2" style="width:64px;height:64px;object-fit:cover">@endif<h1 class="h2 fw-bold mb-0">{{ $business->name }}</h1>
                    @if ($business->verification_status === \App\Enums\VerificationStatus::Verified)
                        <span class="badge text-bg-success"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                    @endif
                    @if ($isPremiumEntitled)
                        <span class="badge text-bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Premium Storefront</span>
                    @endif
                </div>
                @if ($business->tagline)
                    <p class="text-muted mb-2">{{ $business->tagline }}</p>
                @endif
                <div class="small text-secondary">
                    <i class="bi bi-geo-alt me-1 text-primary"></i>
                    {{ $business->address_line_1 }}, {{ $business->locality ? $business->locality->name.', ' : '' }}{{ $business->city?->name }}, {{ $business->state?->name }} - {{ $business->pincode }}
                </div>
            </div>

            <div class="text-md-end">
                <div class="fs-5 fw-bold text-success mb-1">
                    <i class="bi bi-telephone-fill me-1"></i>{{ $business->primary_phone }}
                </div>
                @if ($business->total_reviews > 0)
                    <span class="badge text-bg-dark">
                        <i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float) $business->average_rating, 1) }} ({{ $business->total_reviews }} reviews)
                    </span>
                @endif
                <div class="d-flex flex-wrap justify-content-md-end gap-2 mt-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('business.contact.track', [$business->microsite_slug ?: $business->slug, 'call']) }}">Call</a>@if($isPremiumEntitled && $business->whatsapp_number)<a class="btn btn-sm btn-success" href="{{ route('business.contact.track', [$business->microsite_slug ?: $business->slug, 'whatsapp']) }}">WhatsApp</a>@endif<a class="btn btn-sm btn-outline-secondary" href="{{ route('business.card', $business->microsite_slug ?: $business->slug) }}">Digital card</a></div><div class="small text-muted mt-2">Calling or WhatsApp opens your app; HelpConnect does not confirm call completion or message delivery.</div>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">About {{ $business->name }}</div>
                <div class="card-body">
                    <p class="mb-0">{{ $business->description ?: 'Local business listed on HelpConnect.' }}</p>
                </div>
            </div>

            @if ($isPremiumEntitled && $business->services->isNotEmpty())
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-semibold">Services Offered</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($business->services as $service)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">{{ $service->name }}</div>
                                    <div class="small text-muted">{{ $service->short_description }}</div>
                                </div>
                                <span class="badge text-bg-primary">{{ $service->formattedPrice() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($isPremiumEntitled && $business->products->isNotEmpty())
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white fw-semibold">Product Catalog</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($business->products as $product)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">{{ $product->name }}</div>
                                    <div class="small text-muted">{{ $product->short_description }}</div>
                                </div>
                                <span class="badge text-bg-success">{{ $product->formattedPrice() }} @if($product->unit)/ {{ $product->unit }}@endif</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Business Details</div>
                <div class="card-body small">
                    <p class="mb-2"><strong>Primary Category:</strong> {{ $business->primaryCategory?->name }}</p>
                    <p class="mb-2"><strong>Phone:</strong> {{ $business->primary_phone }}</p>
                    @if ($business->website_url)
                        <p class="mb-2"><strong>Website:</strong> <a href="{{ $business->website_url }}" target="_blank" rel="noopener noreferrer">{{ $business->website_url }}</a></p>
                    @endif
                    <p class="mb-0"><strong>PIN Code:</strong> {{ $business->pincode }}</p>
                    @if ($business->business_hours)<hr><strong>Opening hours</strong>@foreach($business->business_hours as $day => $hours)<div class="d-flex justify-content-between"><span>{{ ucfirst(str_replace('_', ' ', $day)) }}</span><span>{{ $hours }}</span></div>@endforeach @endif
                </div>
            </div>

            @if ($isPremiumEntitled && ($business->upi_id || $business->qrCodes->isNotEmpty()))
                <div class="card border-warning shadow-sm">
                    <div class="card-header bg-warning bg-opacity-25 fw-semibold">Premium Digital Card &amp; UPI</div>
                    <div class="card-body small">
                        @if ($business->upi_id)
                            <p class="mb-2"><strong>UPI ID:</strong> <code>{{ $business->upi_id }}</code></p>
                        @endif
                        @if ($upiQr)<p><strong>UPI ID:</strong> <code>{{ $business->upi_id }}</code></p><img src="{{ $upiQrService->imageUrl($upiQr->upi_uri) }}" alt="UPI payment QR code for {{ $business->name }}" width="180" height="180" class="img-fluid rounded border"><p class="small text-muted mt-2 mb-0">Scan to open your UPI app. This QR code does not prove that a payment succeeded.</p>@endif
                    </div>
                </div>
            @endif
        </aside>
    </div>
</div>
@if($isPremiumEntitled)
<div class="container pb-4"><div class="row g-4"><div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Send an inquiry</div><div class="card-body"><form method="POST" action="{{ route('business.inquiries.store', $business->microsite_slug ?: $business->slug) }}">@csrf<div class="d-none"><label>Website</label><input name="website" tabindex="-1" autocomplete="off"></div><input type="hidden" name="source_url" value="{{ url()->current() }}"><div class="row g-3"><div class="col-md-6"><label class="form-label">Your name</label><input name="sender_name" class="form-control" value="{{ old('sender_name') }}" required></div><div class="col-md-6"><label class="form-label">Indian mobile number</label><input name="sender_phone" class="form-control" value="{{ old('sender_phone') }}" placeholder="10-digit mobile" required></div><div class="col-12"><label class="form-label">Email <span class="text-muted">(optional)</span></label><input name="sender_email" type="email" class="form-control" value="{{ old('sender_email') }}"></div><div class="col-12"><label class="form-label">Subject</label><input name="subject" class="form-control" value="{{ old('subject') }}" required></div><div class="col-12"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="4" required>{{ old('message') }}</textarea></div><div class="col-md-6"><label class="form-label">Preferred contact</label><select name="preferred_contact_method" class="form-select" required><option value="">Choose one</option><option value="phone">Phone</option><option value="whatsapp">WhatsApp</option><option value="email">Email</option></select></div><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="consent" value="1" id="inquiry-consent" required><label class="form-check-label small" for="inquiry-consent">I consent to this business receiving my details to respond to this inquiry.</label></div></div><div class="col-12"><button class="btn btn-primary">Send inquiry</button></div></div></form></div></div></div><div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body"><h2 class="h5 fw-bold">Premium storefront</h2><p class="text-muted small">Services, products, digital card, UPI and direct inquiries in one shareable page.</p><a href="{{ route('business.card', $business->microsite_slug ?: $business->slug) }}" class="btn btn-outline-primary">Download digital card</a></div></div></div></div></div>
@endif
@endsection
