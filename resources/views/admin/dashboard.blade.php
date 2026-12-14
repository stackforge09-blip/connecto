@extends('layouts.app')

@section('title', 'Super Admin Dashboard - HelpConnect')

@section('content')
<div class="container-fluid py-4"><div class="row g-4"><aside class="col-lg-2"><div class="card border-0 shadow-sm sticky-top" style="top:1rem"><div class="card-body"><div class="small text-uppercase fw-semibold text-muted mb-3">Control centre</div><nav class="nav flex-column gap-1"><a class="nav-link rounded bg-primary text-white" href="{{ route('admin.dashboard') }}"><i class="bi bi-grid me-2"></i>Overview</a><a class="nav-link" href="{{ route('admin.businesses.index') }}"><i class="bi bi-shop me-2"></i>Businesses</a><a class="nav-link" href="{{ route('admin.categories.index') }}"><i class="bi bi-diagram-3 me-2"></i>Categories</a><a class="nav-link" href="{{ route('admin.locations.index') }}"><i class="bi bi-geo-alt me-2"></i>Locations</a><a class="nav-link" href="{{ route('admin.inquiries') }}"><i class="bi bi-chat-left-text me-2"></i>Inquiries</a></nav></div></div></aside><section class="col-lg-10">
    <h1 class="h3 fw-bold mb-1">Super Admin Control Center</h1>
    <p class="text-muted small mb-4">Platform-wide operations, verification, revenue, moderation, and security oversight.</p>

    <div class="d-flex flex-wrap gap-2 mb-4"><a class="btn btn-primary" href="{{ route('admin.businesses.index') }}">Manage businesses</a><a class="btn btn-outline-primary" href="{{ route('admin.categories.index') }}">Categories</a><a class="btn btn-outline-primary" href="{{ route('admin.locations.index') }}">Locations</a><a class="btn btn-outline-primary" href="{{ route('admin.inquiries') }}">Inquiries</a></div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Total Users</div>
                    <div class="h4 fw-bold mb-0">{{ $stats['users'] }}</div>
                </div>
            </div>
        </div>
        @foreach ([['Free Listings', $stats['free_listings'], 'info'], ['Premium Listings', $stats['premium_listings'], 'warning'], ['Active Subscriptions', $stats['active_subscriptions'], 'success'], ['Expired Subscriptions', $stats['expired_subscriptions'], 'secondary'], ['Pending Verification', $stats['pending_verification'], 'danger'], ['Total Inquiries', $stats['inquiries'], 'primary'], ['Successful Payments', $stats['successful_payments'], 'success'], ['Failed Payments', $stats['failed_payments'], 'danger'], ['Refunds', $stats['refunds'], 'secondary'], ['Renewals', $stats['renewals'], 'primary'] ] as [$label, $value, $color])
        <div class="col-6 col-md-3"><div class="card shadow-sm border-0 h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="h4 fw-bold text-{{ $color }} mb-0">{{ $value }}</div></div></div></div>
        @endforeach
        <div class="col-6 col-md-3"><div class="card shadow-sm border-0 h-100"><div class="card-body"><div class="text-muted small">Monthly revenue</div><div class="h4 fw-bold text-success mb-0">₹{{ number_format($stats['monthly_revenue_paise'] / 100, 2) }}</div><div class="small text-muted">Captured payments</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm border-0 h-100"><div class="card-body"><div class="text-muted small">Net collected revenue</div><div class="h4 fw-bold mb-0">₹{{ number_format($stats['net_revenue_paise'] / 100, 2) }}</div><div class="small text-muted">Gross less refunds</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm border-0 h-100"><div class="card-body"><div class="text-muted small">Gross collected</div><div class="h4 fw-bold mb-0">₹{{ number_format($stats['gross_revenue_paise'] / 100, 2) }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card shadow-sm border-0 h-100"><div class="card-body"><div class="text-muted small">Refund value</div><div class="h4 fw-bold text-danger mb-0">₹{{ number_format($stats['refunds_paise'] / 100, 2) }}</div></div></div></div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Active Users</div>
                    <div class="h4 fw-bold mb-0">{{ $stats['active_users'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Businesses</div>
                    <div class="h4 fw-bold mb-0">{{ $stats['businesses'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Audit Events</div>
                    <div class="h4 fw-bold mb-0">{{ $stats['audit_logs'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">User Accounts &amp; Lifecycle Management</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Mobile</th>
                        <th>Status</th>
                        <th class="text-end">Lifecycle Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $managedUser)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $managedUser->name }}</div>
                                <div class="small text-muted">{{ $managedUser->email }}</div>
                            </td>
                            <td class="small">{{ $managedUser->role?->name }}</td>
                            <td class="small">{{ $managedUser->phone ?? '—' }}</td>
                            <td>
                                <span class="badge @if($managedUser->isAccountActive()) text-bg-success @elseif($managedUser->isSuspended()) text-bg-danger @else text-bg-secondary @endif">
                                    {{ ucfirst($managedUser->status->value) }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if (! $managedUser->isAccountActive())
                                    <form method="POST" action="{{ route('admin.users.activate', $managedUser) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success">Activate</button>
                                    </form>
                                @endif
                                @if (auth()->id() !== $managedUser->id && ! $managedUser->isSuspended())
                                    <form method="POST" action="{{ route('admin.users.suspend', $managedUser) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Suspend</button>
                                    </form>
                                @endif
                                @if (auth()->id() !== $managedUser->id && ! $managedUser->isDeactivated())
                                    <form method="POST" action="{{ route('admin.users.deactivate', $managedUser) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Deactivate</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Business verification queue</div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Business</th><th>Owner</th><th>Plan</th><th>Signals</th><th class="text-end">Review</th></tr></thead><tbody>
        @forelse($pendingOnboardings as $onboarding)<tr><td class="fw-semibold">{{ $onboarding->business?->name }}</td><td class="small">{{ $onboarding->user?->email }}</td><td>{{ $onboarding->membershipPlan?->name }}</td><td>{{ count($onboarding->duplicate_signals ?? []) ? 'Manual review' : 'Clear' }}</td><td class="text-end"><form method="POST" action="{{ route('admin.onboarding.approve', $onboarding) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">Approve</button></form><form method="POST" action="{{ route('admin.onboarding.reject', $onboarding) }}" class="d-inline ms-1">@csrf<input type="hidden" name="reason" value="Needs additional verification details."><button class="btn btn-sm btn-outline-danger">Reject</button></form></td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4">No listings are waiting for verification.</td></tr>@endforelse
        </tbody></table></div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Recent Security &amp; Account Audit Logs</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Event</th>
                        <th>Actor</th>
                        <th>IP</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentAuditLogs as $log)
                        <tr>
                            <td><code>{{ $log->event }}</code></td>
                            <td class="small">{{ $log->actor?->email ?? 'Guest / System' }}</td>
                            <td class="small">{{ $log->ip_address ?? '—' }}</td>
                            <td class="small text-muted">{{ $log->created_at?->toDateTimeString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section></div></div>
@endsection
