@php
    // Public pages share one design. The admin and business dashboards keep the sidebar layout.
    $isPublicSite = auth()->guest() || request()->routeIs('home', 'search', 'category.show', 'location.*', 'business.public.show', 'verification.notice');
    $siteSettings = \App\Models\PlatformSetting::query()
        ->whereIn('key', ['platform.name', 'platform.tagline', 'platform.logo_path', 'platform.support_email', 'platform.support_phone'])
        ->pluck('value', 'key');
    $siteName = $siteSettings->get('platform.name') ?: config('helpconnect.platform.name');
    $siteTagline = $siteSettings->get('platform.tagline') ?: config('helpconnect.platform.tagline');
    $siteSupportEmail = $siteSettings->get('platform.support_email') ?: config('helpconnect.platform.support_email');
    $siteSupportPhone = $siteSettings->get('platform.support_phone') ?: config('helpconnect.platform.support_phone');
    $siteLogoPath = $siteSettings->get('platform.logo_path');
    $siteLogoUrl = $siteLogoPath ? Storage::url($siteLogoPath) : asset('favicon.svg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $seo['title'] ?? $siteName.' - '.$siteTagline)</title>
    <meta name="description" content="@yield('meta_description', $seo['description'] ?? $siteTagline)">
    <link rel="canonical" href="@yield('canonical', $seo['canonical'] ?? url()->current())">
    <meta property="og:title" content="@yield('title', $seo['title'] ?? $siteName)">
    <meta property="og:description" content="@yield('meta_description', $seo['description'] ?? $siteTagline)">
    <meta property="og:type" content="website">
    <meta property="og:url" content="@yield('canonical', $seo['canonical'] ?? url()->current())">
    <link rel="icon" href="{{ $siteLogoUrl }}">
    @unless ($siteLogoPath)<link rel="alternate icon" href="{{ asset('favicon.ico') }}">@endunless

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (! empty($seo['schema']))
        <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    @stack('structured_data')

    @unless ($isPublicSite)
        <script>
            try {
                if (localStorage.getItem('hc-dashboard-theme') === 'dark') {
                    document.documentElement.dataset.hcTheme = 'dark';
                }
            } catch (_) {}
        </script>
    @endunless

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .hc-suggestions-menu {
            z-index: 1050;
            max-height: 360px;
            overflow-y: auto;
        }
    </style>
    <link href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}" rel="stylesheet">
    @unless ($isPublicSite)
        <link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
    @endunless
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 s-site @unless ($isPublicSite) s-app hc-signed-in @endunless @yield('body_class')">
    <a class="visually-hidden-focusable btn btn-light btn-sm m-2 position-absolute" href="#main-content">Skip to main content</a>

    @if ($isPublicSite)
        @include('public.partials.site-header')
    @else
        @php
            $dashboardUser = auth()->user();
            $activityUrl = $dashboardUser->isSuperAdmin()
                ? route('admin.inquiries')
                : ($dashboardUser->isBusinessOwner() ? route('business.dashboard') : route('account.profile'));
        @endphp
        @if (! request()->routeIs('admin.dashboard'))
            <header class="hc-app-header">
                <div class="hc-app-header-inner">
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn hc-app-menu" type="button" popovertarget="accountSidebar" aria-controls="accountSidebar" aria-label="Open navigation menu">
                            <i class="bi bi-list" aria-hidden="true"></i>
                        </button>
                    <a class="hc-app-header-brand" href="{{ route('home') }}">@if ($siteLogoPath)<img class="hc-brand-logo" src="{{ $siteLogoUrl }}" alt="">@endif<span>{{ $siteName }}</span></a>
                    </div>
                    <div class="hc-app-tools">
                        <a class="hc-app-icon" href="{{ $activityUrl }}" aria-label="Notifications and activity" title="Notifications and activity">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                        </a>
                        <button class="hc-app-icon" type="button" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
                            <i class="bi bi-moon-stars" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </header>
        @endif
        @include('layouts.account-sidebar')
    @endif

    <main id="main-content" class="flex-grow-1">
        @if (session('status'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    @if ($isPublicSite)
        @include('public.partials.site-footer')
    @else
        <footer class="d-foot">
            <span>&copy; {{ date('Y') }} {{ $siteName }}</span>
            <nav aria-label="Footer"><a href="{{ route('home') }}">Home</a><a href="{{ route('search') }}">Search directory</a></nav>
        </footer>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @unless ($isPublicSite)
        <script>
            (() => {
                const root = document.documentElement;
                const themeButton = document.querySelector('[data-theme-toggle]');
                const sidebarButton = document.querySelector('[data-sidebar-collapse]');

                const applyTheme = (theme) => {
                    root.dataset.hcTheme = theme;
                    themeButton?.setAttribute('aria-label', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
                    themeButton?.setAttribute('title', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
                    const icon = themeButton?.querySelector('i');
                    if (icon) icon.className = `bi ${theme === 'dark' ? 'bi-sun' : 'bi-moon-stars'}`;
                };

                applyTheme(localStorage.getItem('hc-dashboard-theme') === 'dark' ? 'dark' : 'light');
                themeButton?.addEventListener('click', () => {
                    const nextTheme = root.dataset.hcTheme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('hc-dashboard-theme', nextTheme);
                    applyTheme(nextTheme);
                });

                if (localStorage.getItem('hc-sidebar-collapsed') === 'true' && window.matchMedia('(min-width: 992px)').matches) {
                    document.body.classList.add('hc-sidebar-collapsed');
                }
                sidebarButton?.setAttribute('aria-expanded', String(!document.body.classList.contains('hc-sidebar-collapsed')));
                sidebarButton?.addEventListener('click', () => {
                    const collapsed = document.body.classList.toggle('hc-sidebar-collapsed');
                    localStorage.setItem('hc-sidebar-collapsed', String(collapsed));
                    sidebarButton.setAttribute('aria-expanded', String(!collapsed));
                    sidebarButton.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
                    sidebarButton.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
                });
            })();
        </script>
    @endunless
    @stack('scripts')
</body>
</html>
