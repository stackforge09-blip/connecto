@extends('layouts.app')

@section('title', 'Super Admin Dashboard - HelpConnect')

@section('body_class', 'hc-admin-dashboard-page')

@push('styles')
    @include('admin.partials.dashboard-styles')
@endpush

@push('scripts')
    @include('admin.partials.dashboard-scripts')
@endpush

@section('content')
@php
    $money = fn (int $paise) => \App\Support\Money::formatInr($paise, includeDecimals: true);
    $kpis = [
        ['Pending verification', number_format($stats['pending_verification']), 'Businesses awaiting review', 'bi-shield-check', $stats['pending_verification'] > 0, '#verification-queue'],
        ['Business listings', number_format($stats['businesses']), number_format($listingStatuses['published']).' published', 'bi-buildings', false, route('admin.businesses.index')],
        ['Customer inquiries', number_format($stats['inquiries']), number_format($activity->last()['inquiries']).' this month', 'bi-chat-left-text', false, route('admin.inquiries')],
        ['Revenue this month', $money($stats['monthly_revenue_paise']), 'Verified captured payments', 'bi-wallet2', false, '#monthly-revenue'],
    ];
@endphp

<div class="hc-admin-toolbar">
    <div class="hc-admin-toolbar-identity">
        <button class="btn hc-app-menu" type="button" popovertarget="accountSidebar" aria-controls="accountSidebar" aria-label="Open navigation menu">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <a class="hc-app-header-brand" href="{{ route('home') }}">@if ($siteLogoPath)<img class="hc-brand-logo" src="{{ $siteLogoUrl }}" alt="">@endif<span>{{ $siteName }}</span></a>
        <nav aria-label="Breadcrumb" class="small">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item text-body-secondary">Dashboard</li>
            <li class="breadcrumb-item active fw-semibold" aria-current="page">Overview</li>
        </ol>
        </nav>
    </div>
    <div class="hc-admin-toolbar-tools">
        <div class="hc-admin-search input-group">
            <label class="input-group-text bg-white" for="dashboardSearch"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search recent dashboard records</span></label>
            <input class="form-control" id="dashboardSearch" type="search" placeholder="Search recent records" aria-describedby="dashboardSearchStatus">
        </div>
        <span class="hc-admin-status" data-dashboard-health="{{ route('health') }}" role="status">Checking status</span>
        <a class="hc-app-icon" href="{{ route('admin.inquiries') }}" aria-label="Notifications and inquiries" title="Notifications and inquiries">
            <i class="bi bi-bell" aria-hidden="true"></i>
        </a>
        <button class="hc-app-icon" type="button" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
            <i class="bi bi-moon-stars" aria-hidden="true"></i>
        </button>
        <span class="visually-hidden" id="dashboardSearchStatus" role="status"></span>
    </div>
</div>

<div class="container-fluid hc-admin-overview px-3 px-lg-4 py-3">
    <section class="d-hero" aria-labelledby="admin-title">
        <div class="d-head">
            <div>
                <h1 id="admin-title">Super Admin Dashboard</h1>
                <p>{{ now()->format('l, j F Y') }}</p>
            </div>
            <div class="d-actions">
                <a class="btn btn-outline-light" href="#verification-queue">Review queue</a>
                <a class="btn btn-warning" href="{{ route('admin.businesses.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add business</a>
            </div>
        </div>
        <div class="d-stats">
            @foreach ($kpis as [$label, $value, $detail, $icon, $alert, $href])
                <a href="{{ $href }}" @class(['d-stat', 'is-alert' => $alert])>
                    <span class="d-stat-top">{{ $label }} <i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                    <strong>{{ $value }}</strong>
                    <small>{{ $detail }}</small>
                    <span class="d-stat-link" aria-hidden="true">View details <i class="bi bi-arrow-up-right"></i></span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-6">
            @include('admin.partials.monthly-chart', ['title' => 'Monthly inquiries', 'metric' => 'inquiries'])
        </div>
        <div class="col-12 col-xl-6">
            @include('admin.partials.monthly-chart', ['title' => 'Monthly revenue', 'metric' => 'revenue_paise'])
        </div>
    </div>

    <section class="card hc-admin-panel mb-3" id="verification-queue">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 mb-0">Business verification queue</h2>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.businesses.index', ['status' => 'pending_review']) }}">Pending listings</a>
        </div>
        @if ($pendingOnboardings->isEmpty())
            <div class="hc-admin-queue-empty">
                <span class="hc-admin-queue-icon mb-3"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                <p class="fw-semibold mb-1">No listings waiting for verification</p>
                <p class="small text-body-secondary mb-0">New onboarding submissions will appear here.</p>
            </div>
        @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 d-stack" data-dashboard-table>
                <caption class="visually-hidden">Business verification queue</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Sr. No.</th>
                        <th scope="col">Business</th>
                        <th scope="col">Owner</th>
                        <th scope="col">Plan</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Signals</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendingOnboardings as $onboarding)
                        <tr data-dashboard-record="{{ implode(' ', [$onboarding->business?->name, $onboarding->user?->email, $onboarding->membershipPlan?->name]) }}">
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $onboarding->business?->name ?? '—' }}</td>
                            <td data-label="Owner">{{ $onboarding->user?->email ?? '—' }}</td>
                            <td data-label="Plan">{{ $onboarding->membershipPlan?->name ?? '—' }}</td>
                            <td data-label="Submitted" class="text-nowrap">{{ $onboarding->submitted_at?->format('d M Y') ?? '—' }}</td>
                            <td data-label="Signals">
                                @if (count($onboarding->duplicate_signals ?? []))
                                    <span class="badge text-bg-warning">Manual review</span>
                                @else
                                    <span class="badge text-bg-light">Clear</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2">
                                    <form method="POST" action="{{ route('admin.onboarding.approve', $onboarding) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" type="submit">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.onboarding.reject', $onboarding) }}">
                                        @csrf
                                        <input type="hidden" name="reason" value="Needs additional verification details.">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-dashboard-no-matches hidden><td colspan="7" class="text-center text-body-secondary py-4">No matching submissions.</td></tr>
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-6">
            <section class="card hc-admin-panel h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3">Listings by status</h2>
                    <ul class="list-unstyled mb-0 d-grid gap-3">
                        @foreach ($listingStatuses as $status => $count)
                            @php $share = $count * 100 / max(1, $stats['businesses']); @endphp
                            <li class="hc-admin-status-row">
                                <span class="hc-admin-status-tag hc-admin-status-tag-{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }} ({{ number_format($count) }})</span>
                                <div class="hc-admin-status-track" aria-hidden="true">
                                    <span class="hc-admin-status-fill hc-admin-status-fill-{{ $status }}" style="width: {{ $share }}%"></span>
                                </div>
                                <strong class="text-end">{{ round($share, 1) }}%</strong>
                            </li>
                        @endforeach
                    </ul>

                    <h3 class="h6 border-top mt-4 pt-3 mb-2">Memberships</h3>
                    <dl class="row small mb-0">
                        @foreach ([
                            'Free listings' => $stats['free_listings'],
                            'Premium listings' => $stats['premium_listings'],
                            'Active subscriptions' => $stats['active_subscriptions'],
                            'Expired subscriptions' => $stats['expired_subscriptions'],
                            'Activations in the last year' => $stats['renewals'],
                        ] as $label => $value)
                            <dt class="col-8 fw-normal">{{ $label }}</dt>
                            <dd class="col-4 text-end fw-semibold mb-2">{{ number_format($value) }}</dd>
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-6">
            <section class="card hc-admin-panel h-100">
                <div class="card-body">
                    <h2 class="h5 mb-3">Payments overview</h2>
                    <div class="border-bottom pb-3 mb-3">
                        <div class="small text-body-secondary mb-1">Net collected revenue</div>
                        <strong class="hc-admin-kpi-value">{{ $money($stats['net_revenue_paise']) }}</strong>
                        <div class="hc-admin-status-track mt-2" aria-hidden="true">
                            <span class="hc-admin-status-fill hc-admin-status-fill-published" style="width: {{ $stats['net_revenue_paise'] * 100 / max(1, $stats['gross_revenue_paise']) }}%"></span>
                        </div>
                    </div>
                    <dl class="row small mb-0">
                        @foreach ([
                            'Gross collected' => $money($stats['gross_revenue_paise']),
                            'Refund value' => $money($stats['refunds_paise']),
                            'Successful payments' => number_format($stats['successful_payments']),
                            'Failed payments' => number_format($stats['failed_payments']),
                            'Refunded payments' => number_format($stats['refunds']),
                        ] as $label => $value)
                            <dt class="col-7 fw-normal">{{ $label }}</dt>
                            <dd class="col-5 text-end fw-semibold mb-2 text-break">{{ $value }}</dd>
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>
    </div>

    <section class="card hc-admin-panel mb-3">
        <div class="card-body pb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 mb-0">User accounts</h2>
            <span class="small text-body-secondary">{{ number_format($stats['active_users']) }} active of {{ number_format($stats['users']) }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 d-stack" data-dashboard-table>
                <caption class="visually-hidden">Recent user accounts and account actions</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Sr. No.</th>
                        <th scope="col">User</th>
                        <th scope="col">Role</th>
                        <th scope="col">Mobile</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $managedUser)
                        <tr data-dashboard-record="{{ implode(' ', [$managedUser->name, $managedUser->email, $managedUser->role?->name, $managedUser->phone, $managedUser->status->value]) }}">
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex gap-2 align-items-center">
                                    <span class="hc-admin-account-avatar" aria-hidden="true">{{ Str::of($managedUser->name)->squish()->explode(' ')->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('') }}</span>
                                    <div>
                                        <div class="fw-semibold text-nowrap">{{ $managedUser->name }}</div>
                                        <div class="small text-body-secondary">{{ $managedUser->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Role"><span class="badge rounded-pill text-bg-light text-nowrap">{{ $managedUser->role?->name ?? '—' }}</span></td>
                            <td data-label="Mobile" class="text-nowrap">{{ $managedUser->phone ?? '—' }}</td>
                            <td data-label="Status">
                                @include('layouts.status', ['value' => $managedUser->status->value])
                            </td>
                            <td>
                                <div class="d-flex justify-content-end gap-2">
                                    @if (! $managedUser->isAccountActive())
                                        <form method="POST" action="{{ route('admin.users.activate', $managedUser) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                        </form>
                                    @endif
                                    @if (auth()->id() !== $managedUser->id && ! $managedUser->isSuspended())
                                        <form method="POST" action="{{ route('admin.users.suspend', $managedUser) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Suspend</button>
                                        </form>
                                    @endif
                                    @if (auth()->id() !== $managedUser->id && ! $managedUser->isDeactivated())
                                        <form method="POST" action="{{ route('admin.users.deactivate', $managedUser) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Deactivate</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-body-secondary py-4">No user accounts to show.</td></tr>
                    @endforelse
                    <tr data-dashboard-no-matches hidden><td colspan="6" class="text-center text-body-secondary py-4">No matching user accounts.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card hc-admin-panel">
        <div class="card-body pb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 mb-0">Recent audit events</h2>
            <span class="small text-body-secondary">{{ number_format($stats['audit_logs']) }} total events</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 d-stack" data-dashboard-table>
                <caption class="visually-hidden">Recent security and account events</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col">Sr. No.</th>
                        <th scope="col">Event</th>
                        <th scope="col">Actor</th>
                        <th scope="col">IP address</th>
                        <th scope="col">Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentAuditLogs as $log)
                        <tr data-dashboard-record="{{ implode(' ', [$log->event, $log->actor?->email, $log->ip_address, $log->created_at?->toDateTimeString()]) }}">
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td><code class="hc-admin-event">{{ $log->event }}</code></td>
                            <td data-label="Actor">{{ $log->actor?->email ?? 'Guest / System' }}</td>
                            <td data-label="IP address">{{ $log->ip_address ?? '—' }}</td>
                            <td data-label="Timestamp" class="text-nowrap">{{ $log->created_at?->toDateTimeString() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">No audit events to show.</td></tr>
                    @endforelse
                    <tr data-dashboard-no-matches hidden><td colspan="5" class="text-center text-body-secondary py-4">No matching audit events.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
