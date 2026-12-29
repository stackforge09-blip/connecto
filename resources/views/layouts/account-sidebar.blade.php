@php
    $sidebarUser = auth()->user();
    $canUseDashboard = $sidebarUser->isAccountActive() && $sidebarUser->hasVerifiedEmail();

    $sidebarLinks = match (true) {
        $canUseDashboard && $sidebarUser->isSuperAdmin() => [
            ['Overview', 'bi-grid', 'admin.dashboard'],
            ['Businesses', 'bi-shop', 'admin.businesses.index', ['admin.businesses.*']],
            ['Categories', 'bi-diagram-3', 'admin.categories.index'],
            ['Locations', 'bi-geo-alt', 'admin.locations.index'],
            ['Site settings', 'bi-sliders', 'admin.settings'],
            ['Inquiries', 'bi-chat-left-text', 'admin.inquiries'],
        ],
        $canUseDashboard && $sidebarUser->isBusinessOwner() => [
            ['My businesses', 'bi-shop', 'business.dashboard', ['business.listings.*', 'business.microsite.*', 'business.payments.*']],
            ['Add a business', 'bi-plus-circle', 'business.onboarding.start', ['business.onboarding.*']],
        ],
        default => [],
    };

    $sidebarLinks[] = ['Home', 'bi-house', 'home'];
    $sidebarLinks[] = ['Search directory', 'bi-search', 'search', ['search.*', 'category.show', 'location.*', 'business.public.show']];

    if ($sidebarUser->isAccountActive()) {
        $sidebarLinks[] = ['Account settings', 'bi-person-gear', 'account.profile'];

        if (! $sidebarUser->hasVerifiedEmail()) {
            $sidebarLinks[] = ['Verify email', 'bi-envelope-check', 'verification.notice'];
        }
    }
@endphp

<aside class="hc-sidebar" id="accountSidebar" popover="auto" aria-labelledby="accountSidebarTitle">
    <div class="hc-sidebar-panel">
        <div class="hc-sidebar-top">
            <a class="hc-sidebar-brand" id="accountSidebarTitle" href="{{ route('home') }}">
                @if ($siteLogoPath)<img class="hc-brand-logo" src="{{ $siteLogoUrl }}" alt="">@endif
                <span>{{ $siteName }}</span>
            </a>
            <button class="hc-sidebar-collapse" type="button" data-sidebar-collapse aria-label="Collapse sidebar" title="Collapse sidebar" aria-expanded="true">
                <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
            </button>
            <button class="btn btn-sm btn-outline-light hc-sidebar-dismiss" type="button" popovertarget="accountSidebar" popovertargetaction="hide">Close</button>
        </div>

        <nav aria-label="Account navigation" class="d-grid gap-1">
            @foreach ($sidebarLinks as $link)
                @php
                    [$label, $icon, $routeName] = $link;
                    $active = request()->routeIs($routeName, ...($link[3] ?? []));
                @endphp
                <a href="{{ route($routeName) }}" @class(['hc-sidebar-link', 'is-active' => $active]) @if (request()->routeIs($routeName)) aria-current="page" @endif title="{{ $label }}">
                    <i class="bi {{ $icon }}" aria-hidden="true"></i><span class="hc-sidebar-label">{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="mt-auto pt-4">
            <div>
                <div class="hc-sidebar-user">
                    <span class="d-avatar" aria-hidden="true">{{ Str::upper(Str::substr(trim($sidebarUser->name), 0, 1)) }}</span>
                    <div>{{ $sidebarUser->name }}<small>{{ $sidebarUser->role?->name }}</small></div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="hc-sidebar-link" title="Log out">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="hc-sidebar-label">Log out</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
