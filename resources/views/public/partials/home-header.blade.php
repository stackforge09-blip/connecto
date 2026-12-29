@php
    $homeNavigation = [
        ['Categories', '#popular-categories-heading'],
        ['Businesses', '#featured-businesses-heading'],
        ['Cities', '#popular-cities-heading'],
        ['Services', '#popular-services-heading'],
    ];
@endphp

<header class="hc-home-header">
    <div class="hc-home-shell hc-home-header-inner">
        <a class="hc-home-brand" href="{{ route('home') }}">
            @if ($siteLogoPath)<img class="hc-home-brand-logo" src="{{ $siteLogoUrl }}" alt="">@else<span class="hc-home-brand-mark"><i class="bi bi-compass-fill" aria-hidden="true"></i></span>@endif
            {{ $siteName }}
        </a>

        <nav class="hc-home-header-nav" aria-label="Main navigation">
            @foreach ($homeNavigation as [$label, $target])
                <a href="{{ $target }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="hc-home-header-actions">
            <a class="hc-home-header-login" href="{{ route('login') }}">Log in</a>
            <a class="hc-home-button hc-home-button-gold hc-home-header-list" href="{{ route('register') }}">List your business <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>

            <details class="hc-home-menu" id="home-menu">
                <summary><i class="bi bi-list" aria-hidden="true"></i> Menu</summary>
                <nav aria-label="Mobile navigation">
                    @foreach ($homeNavigation as [$label, $target])
                        <a href="{{ $target }}">{{ $label }}</a>
                    @endforeach
                    <a class="hc-home-button hc-home-button-gold" href="{{ route('register') }}">List your business <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </nav>
            </details>
        </div>
    </div>
</header>

@push('scripts')
    <script>
        (() => {
            const menu = document.getElementById('home-menu');

            document.addEventListener('click', (event) => {
                if (!menu.open) return;

                if (!menu.contains(event.target) || event.target.closest?.('a')) {
                    menu.open = false;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && menu.open) {
                    const restoreFocus = menu.contains(document.activeElement);
                    menu.open = false;

                    if (restoreFocus) menu.querySelector('summary').focus();
                }
            });
        })();
    </script>
@endpush
