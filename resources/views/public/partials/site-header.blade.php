@php
    $siteUser = auth()->user();
    $siteLinks = [
        ['Browse', route('search')],
        ['Categories', route('home').'#popular-categories-heading'],
        ['Cities', route('home').'#popular-cities-heading'],
        ['Services', route('home').'#popular-services-heading'],
    ];
    $dashboardRoute = match (true) {
        ! $siteUser || ! $siteUser->isAccountActive() || ! $siteUser->hasVerifiedEmail() => null,
        $siteUser->isSuperAdmin() => 'admin.dashboard',
        $siteUser->isBusinessOwner() => 'business.dashboard',
        default => null,
    };
@endphp

<header class="s-header">
    <div class="s-wrap s-header-row">
        <a class="s-brand" href="{{ route('home') }}">@if ($siteLogoPath)<img class="hc-brand-logo" src="{{ $siteLogoUrl }}" alt="">@endif<span>{{ $siteName }}</span></a>

        <nav class="s-header-nav" aria-label="Main navigation">
            @foreach ($siteLinks as [$label, $url])
                <a href="{{ $url }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="s-header-actions">
            @guest
                <a class="s-header-login" href="{{ route('login') }}">Log in</a>
                <a class="s-btn s-btn-sun s-header-cta" href="{{ route('register') }}">List your business</a>
            @endguest

            <details @class(['s-menu', 's-menu-guest' => ! $siteUser]) id="site-menu">
                <summary>
                    @if ($siteUser)
                        <i class="bi bi-person-circle" aria-hidden="true"></i> Account
                    @else
                        <i class="bi bi-list" aria-hidden="true"></i> Menu
                    @endif
                </summary>
                <nav aria-label="{{ $siteUser ? 'Account' : 'Mobile' }} navigation">
                    @if ($siteUser)
                        <p>{{ $siteUser->name }}</p>
                        @if ($dashboardRoute)
                            <a href="{{ route($dashboardRoute) }}">Dashboard</a>
                        @endif
                        @if ($siteUser->isAccountActive())
                            <a href="{{ route('account.profile') }}">Account settings</a>
                        @endif
                    @endif
                    @foreach ($siteLinks as [$label, $url])
                        <a class="s-menu-small" href="{{ $url }}">{{ $label }}</a>
                    @endforeach
                    @if ($siteUser)
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('register') }}">List your business</a>
                    @endif
                </nav>
            </details>
        </div>
    </div>
</header>

@push('scripts')
<script>
(() => {
    const menu = document.getElementById('site-menu');
    document.addEventListener('click', (event) => {
        if (menu.open && (!menu.contains(event.target) || event.target.closest('a'))) menu.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.open) return;
        const restoreFocus = menu.contains(document.activeElement);
        menu.open = false;
        if (restoreFocus) menu.querySelector('summary').focus();
    });
})();
</script>
@endpush
