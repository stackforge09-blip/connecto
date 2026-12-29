{{-- How the site works, played out on a phone with real listings. --}}
@php
    $example = $needs->first();
    $results = $example['businesses'];
    $pick = $results->first();
@endphp
<section class="s-section s-wash" aria-labelledby="home-steps-heading">
    <div class="s-wrap s-steps" id="home-steps">
        <div class="s-phone" aria-hidden="true">
            <div class="s-phone-body">
                <div class="s-screen s-screen-search is-on">
                    <b>Find a good local business</b>
                    <div><small>Where</small>All of India</div>
                    <div><small>What</small><span class="s-type">{{ $example['category']->name }}</span></div>
                    <span class="s-btn s-btn-sun">Search</span>
                </div>
                <div class="s-screen s-screen-list">
                    <b>{{ $example['category']->name }}</b>
                    @foreach ($results as $business)
                        <div>
                            <span class="s-photo">@include('public.partials.listing-photo', ['business' => $business])</span>
                            <span><strong>{{ $business->name }}</strong><small>{{ $business->city?->name }}</small></span>
                            @if ($business->total_reviews > 0)<span class="s-score">{{ number_format((float) $business->average_rating, 1) }}</span>@endif
                        </div>
                    @endforeach
                </div>
                <div class="s-screen s-screen-call">
                    <span class="s-photo">@include('public.partials.listing-photo', ['business' => $pick])</span>
                    <b>{{ $pick->name }}</b>
                    <p>{{ $pick->primaryCategory?->name }}, {{ $pick->city?->name }}</p>
                    <span class="s-btn s-btn-sun"><i class="bi bi-telephone-fill"></i> Call</span>
                    <span class="s-btn s-btn-chat"><i class="bi bi-whatsapp"></i> WhatsApp</span>
                </div>
            </div>
        </div>
        <div>
            <h2 id="home-steps-heading">From search to phone call in three steps</h2>
            <ol class="s-step-list">
                @foreach ([
                    'Search' => 'Type a business, a service or a PIN code, or just tap a city on the map.',
                    'Compare' => 'Look at ratings, prices and the verified badge side by side.',
                    'Call or WhatsApp' => 'Contact the business directly. You don’t need an account.',
                ] as $title => $text)
                    <li>
                        <button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <span class="s-step-no" aria-hidden="true">{{ $loop->iteration }}</span>
                            <span><strong>{{ $title }}</strong>{{ $text }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
            <a class="s-btn" href="#home-search">Start a search</a>
        </div>
    </div>
</section>
