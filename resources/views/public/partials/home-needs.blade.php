{{-- Starts from what the visitor needs, then shows the best-rated businesses for it. --}}
<section class="s-needs" aria-labelledby="home-needs-heading">
    <div class="s-wrap">
        <div class="s-needs-pick">
            <p class="s-needs-kicker">Find local help</p>
            <h2 id="home-needs-heading">What do you need help with?</h2>
            <p class="s-needs-lead">Choose a category to see local businesses and ratings.</p>
            <div class="s-needs-tabs" id="home-needs" role="tablist" aria-labelledby="home-needs-heading">
                @foreach ($needs as $need)
                    <button type="button" role="tab" id="need-tab-{{ $loop->index }}" aria-controls="need-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">
                        <i class="bi {{ $need['category']->icon_class }}" aria-hidden="true"></i>{{ $need['title'] }}
                    </button>
                @endforeach
            </div>
        </div>
        @foreach ($needs as $need)
            <div class="s-need" role="tabpanel" id="need-{{ $loop->index }}" aria-labelledby="need-tab-{{ $loop->index }}" @if (! $loop->first) hidden @endif>
                <div class="s-need-photo"><img src="{{ asset('images/site/'.$need['photo'].'.webp') }}" width="960" height="720" alt="" loading="lazy" decoding="async"></div>
                <div class="s-need-card">
                    <h3>Top rated in {{ $need['category']->name }}</h3>
                    <ul>
                        @foreach ($need['businesses'] as $business)
                            <li>
                                <a href="{{ route('business.public.show', $business->slug) }}">
                                    <span><strong>{{ $business->name }}</strong><small>{{ $business->city?->name }}</small></span>
                                    @if ($business->total_reviews > 0)
                                        <span class="s-score"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ number_format((float) $business->average_rating, 1) }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a class="s-btn s-btn-sun s-btn-wide" href="{{ route('category.show', $need['category']->slug) }}">See all in {{ $need['category']->name }}</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
