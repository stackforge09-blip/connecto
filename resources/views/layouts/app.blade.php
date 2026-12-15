<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $seo['title'] ?? config('helpconnect.platform.name').' - '.config('helpconnect.platform.tagline'))</title>
    <meta name="description" content="@yield('meta_description', $seo['description'] ?? 'Discover verified local businesses, categories, and services across India on HelpConnect.')">
    <link rel="canonical" href="@yield('canonical', $seo['canonical'] ?? url()->current())">
    <meta property="og:title" content="@yield('title', $seo['title'] ?? config('helpconnect.platform.name'))">
    <meta property="og:description" content="@yield('meta_description', $seo['description'] ?? config('helpconnect.platform.tagline'))">
    <meta property="og:type" content="website">
    <meta property="og:url" content="@yield('canonical', $seo['canonical'] ?? url()->current())">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

    @if (! empty($seo['schema']))
        <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    @stack('structured_data')

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .hc-hero {
            background: linear-gradient(135deg, #0d3b66 0%, #1d5fa7 100%);
            color: #ffffff;
        }
        .hc-suggestions-menu {
            z-index: 1050;
            max-height: 360px;
            overflow-y: auto;
        }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable btn btn-light btn-sm m-2 position-absolute" href="#main-content">Skip to main content</a>

    <nav class="navbar navbar-expand-lg hc-navbar" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand hc-brand" href="{{ route('home') }}">
                <span class="hc-brand-mark"><i class="bi bi-compass" aria-hidden="true"></i></span>{{ config('helpconnect.platform.name') }}
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#hcNavbar" aria-controls="hcNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="hcNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('search') }}">Search Directory</a>
                    </li>
                    @auth
                        @if (auth()->user()->isBusinessOwner())
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('business.dashboard') }}">Business Dashboard</a>
                            </li>
                        @endif
                        @if (auth()->user()->isSuperAdmin())
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.dashboard') }}">Admin Dashboard</a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Log in</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-warning btn-sm fw-semibold px-3" href="{{ route('register') }}">List Your Business</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('account.profile') }}">
                                <i class="bi bi-person-circle me-1" aria-hidden="true"></i>{{ auth()->user()->name }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm">
                                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Logout
                                </button>
                            </form>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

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

    <footer class="hc-footer mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <a class="hc-footer-brand" href="{{ route('home') }}"><span class="hc-brand-mark"><i class="bi bi-compass" aria-hidden="true"></i></span>{{ config('helpconnect.platform.name') }}</a>
                    <p class="hc-footer-copy">A more confident way to discover, compare, and connect with trusted local businesses across India.</p>
                    <span class="hc-footer-pill"><i class="bi bi-shield-check" aria-hidden="true"></i> Built for trusted local connections</span>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <div class="hc-footer-heading">Discover</div>
                    <a class="hc-footer-link" href="{{ route('search') }}">Search directory</a>
                    <a class="hc-footer-link" href="{{ route('sitemap') }}">Explore sitemap</a>
                    <a class="hc-footer-link" href="{{ route('home') }}#popular-categories-heading">Popular categories</a>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <div class="hc-footer-heading">For businesses</div>
                    <a class="hc-footer-link" href="{{ route('register') }}">List your business</a>
                    <a class="hc-footer-link" href="{{ route('login') }}">Business login</a>
                    <a class="hc-footer-link" href="{{ route('register') }}">Premium storefronts</a>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="hc-footer-heading">The HelpConnect promise</div>
                    <p class="hc-footer-copy mt-0">Local discovery should feel simple, useful, and human. That is what we are building.</p>
                    <div class="d-flex gap-2"><span class="hc-footer-pill"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified</span><span class="hc-footer-pill"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Fast</span></div>
                </div>
            </div>
            <div class="hc-footer-bottom">
                <span>&copy; {{ date('Y') }} {{ config('helpconnect.platform.name') }} &middot; India Local Business Directory</span>
                <div class="d-flex gap-3"><a href="{{ route('search') }}">Search</a><a href="{{ route('sitemap') }}">Sitemap</a><span>Currency: {{ config('helpconnect.currency.code') }} ({{ config('helpconnect.currency.symbol') }})</span></div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @stack('scripts')
</body>
</html>
