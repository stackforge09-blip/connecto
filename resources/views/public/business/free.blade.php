<div class="s-wrap s-free @if ($isVerified)is-verified @endif">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            @if ($business->city)
                <li class="breadcrumb-item"><a href="{{ route('location.city', ['state' => $business->state->slug, 'city' => $business->city->slug]) }}">{{ $business->city->name }}</a></li>
            @endif
            @if ($business->primaryCategory)
                <li class="breadcrumb-item"><a href="{{ route('category.show', $business->primaryCategory->slug) }}">{{ $business->primaryCategory->name }}</a></li>
            @endif
        </ol>
    </nav>
    <header class="s-free-head">
        @if ($photos->isNotEmpty() || $categoryPhoto)
            <figure>
                <img src="{{ $photos->first()['src'] ?? $categoryPhoto }}" alt="{{ $photos->first()['alt'] ?? ($business->primaryCategory?->name.' in '.$business->city?->name) }}">
                @if ($categoryPhoto)<figcaption><i class="bi bi-image" aria-hidden="true"></i> Representative category image</figcaption>@endif
            </figure>
        @endif
        <div>
            <div class="s-free-title-row">
                <h1>{{ $business->name }}</h1>
                @if ($isVerified)<span class="s-free-verified"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified</span>@endif
            </div>
            @if ($business->tagline)<p class="s-free-tagline">{{ $business->tagline }}</p>@endif
            <p class="s-free-meta">
                @if ($business->total_reviews > 0)
                    <span class="s-rating"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ number_format((float) $business->average_rating, 1) }} <small>({{ number_format($business->total_reviews) }} {{ Str::plural('rating', $business->total_reviews) }})</small></span>
                @endif
                @if ($business->primaryCategory)<span class="s-free-category"><i class="bi bi-grid-1x2" aria-hidden="true"></i>{{ $business->primaryCategory->name }}</span>@endif
            </p>
            <div class="s-biz-actions" id="biz-actions">
                <a class="s-btn" href="{{ $callUrl }}" rel="nofollow"><i class="bi bi-telephone-fill" aria-hidden="true"></i> Call</a>
                <a class="s-btn s-btn-chat" href="{{ $chatUrl }}" rel="nofollow"><i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp</a>
            </div>
        </div>
    </header>

    <div class="s-free-grid">
        <div>
            <section id="overview">
                <h2>About</h2>
                <p>{{ $business->description ?: 'Local business listed on HelpConnect.' }}</p>
                @if ($business->established_year)<p>Established in {{ $business->established_year }}.</p>@endif
            </section>
            <section id="contact">
                <h2>Contact</h2>
                <dl class="s-free-facts">
                    <div><dt>Phone</dt><dd><a href="{{ $callUrl }}" rel="nofollow">{{ $phone }}</a></dd></div>
                    <div><dt>Address</dt><dd>{{ $address }}<br><a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer">Get directions</a></dd></div>
                    @if ($business->email)<div><dt>Email</dt><dd><a href="mailto:{{ $business->email }}">{{ $business->email }}</a></dd></div>@endif
                    @if ($business->website_url)<div><dt>Website</dt><dd><a href="{{ $business->website_url }}" target="_blank" rel="noopener noreferrer">Visit website</a></dd></div>@endif
                </dl>
            </section>
        </div>
        <aside class="s-upsell">
            <h2>Is this your business?</h2>
            <p>With Premium this page becomes your own website, with:</p>
            <ul>
                @foreach (['Services and products with prices', 'Your photos, colour and offers', 'An inquiry form', 'UPI and WhatsApp QR codes'] as $perk)
                    <li><i class="bi bi-check-lg" aria-hidden="true"></i>{{ $perk }}</li>
                @endforeach
            </ul>
            @if (auth()->id() === $business->owner_id)
                <a class="s-btn" href="{{ route('business.listings.show', $business) }}">Upgrade to Premium</a>
            @elseif (auth()->guest())
                <a class="s-btn" href="{{ route('login') }}">Log in to upgrade</a>
            @endif
        </aside>
    </div>
</div>

@if ($similar->isNotEmpty())
    <section class="s-section s-wash" id="similar">
        <div class="s-wrap">
            <div class="s-head">
                <h2>Similar businesses in {{ $business->city->name }}</h2>
                <a href="{{ route('location.city', ['state' => $business->state->slug, 'city' => $business->city->slug]) }}">See all in {{ $business->city->name }}</a>
            </div>
            <div class="s-cards s-cards-rail">
                @foreach ($similar as $item)
                    @include('public.partials.business-card', ['business' => $item])
                @endforeach
            </div>
        </div>
    </section>
@endif

