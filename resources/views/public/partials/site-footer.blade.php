<footer class="s-footer">
    <div class="s-wrap">
        <div class="s-footer-grid">
            <div>
                <a class="s-brand" href="{{ route('home') }}">@if ($siteLogoPath)<img class="hc-brand-logo" src="{{ $siteLogoUrl }}" alt="">@endif<span>{{ $siteName }}</span></a>
                <p>Find, compare and contact local businesses across India.</p>
            </div>
            <nav aria-label="Discover">
                <h2>Discover</h2>
                <a href="{{ route('search') }}">Search directory</a>
                <a href="{{ route('home') }}#popular-categories-heading">Popular categories</a>
                <a href="{{ route('search', ['verified' => 1]) }}">Verified businesses</a>
            </nav>
            <nav aria-label="For businesses">
                <h2>For businesses</h2>
                @guest
                    <a href="{{ route('register') }}">List your business</a>
                    <a href="{{ route('login') }}">Business login</a>
                @endguest
                <a href="{{ route('search', ['premium' => 1]) }}">Premium storefronts</a>
            </nav>
            @if ($siteSupportEmail || $siteSupportPhone)
                <nav aria-label="Support">
                    <h2>Support</h2>
                    @if ($siteSupportEmail)<a href="mailto:{{ $siteSupportEmail }}">{{ $siteSupportEmail }}</a>@endif
                    @if ($siteSupportPhone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $siteSupportPhone) }}">{{ $siteSupportPhone }}</a>@endif
                </nav>
            @endif
        </div>
        <div class="s-footer-end">
            <span>&copy; {{ date('Y') }} {{ $siteName }}, India Local Business Directory</span>
            <span>Prices in {{ config('helpconnect.currency.code') }} ({{ config('helpconnect.currency.symbol') }})</span>
        </div>
    </div>
</footer>
