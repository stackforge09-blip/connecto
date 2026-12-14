@extends('layouts.app')

@section('title', 'Inquiries - '.$business->name)

@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><p class="text-uppercase small fw-semibold text-primary mb-1">Lead centre</p><h1 class="h3 fw-bold mb-0">Inquiries for {{ $business->name }}</h1></div>
        <a href="{{ route('business.listings.show', $business) }}" class="btn btn-outline-secondary">Back to listing</a>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([['Total leads', $stats->total ?? 0, 'primary'], ['New', $stats->new_count ?? 0, 'warning'], ['Contacted', $stats->contacted_count ?? 0, 'info'], ['Converted', $stats->converted_count ?? 0, 'success']] as [$label, $value, $color])
            <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="display-6 fw-bold text-{{ $color }}">{{ $value }}</div></div></div></div>
        @endforeach
    </div>

    <form class="card border-0 shadow-sm mb-4" method="GET">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">All statuses</option>@foreach (['new','contacted','qualified','converted','closed'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="col-md-3"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Filter leads</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Sender</th><th>Contact</th><th>Inquiry</th><th>Received</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse ($inquiries as $inquiry)<tr>
            <td><div class="fw-semibold">{{ $inquiry->sender_name }}</div><div class="small text-muted">{{ $inquiry->sender_email ?: 'No email provided' }}</div></td>
            <td><a href="tel:{{ $inquiry->sender_phone }}">{{ $inquiry->sender_phone }}</a><div class="small text-muted">Prefers {{ ucfirst($inquiry->preferred_contact_method ?: 'phone') }}</div></td>
            <td class="text-wrap" style="min-width:220px"><div class="fw-semibold">{{ $inquiry->subject }}</div><div class="small text-muted">{{ Str::limit($inquiry->message, 120) }}</div>@if($inquiry->is_duplicate)<span class="badge text-bg-secondary mt-1">Possible duplicate</span>@endif</td>
            <td class="text-nowrap">{{ $inquiry->created_at->format('d M Y, h:i A') }}</td>
            <td><span class="badge text-bg-{{ $inquiry->status->value === 'converted' ? 'success' : ($inquiry->status->value === 'new' ? 'warning' : 'primary') }}">{{ ucfirst($inquiry->status->value) }}</span></td>
            <td><details><summary class="btn btn-sm btn-outline-primary">Manage</summary><form class="mt-2" method="POST" action="{{ route('business.listings.inquiries.update', [$business, $inquiry]) }}">@csrf @method('PATCH')<select class="form-select form-select-sm mb-2" name="status">@foreach(['new','contacted','qualified','converted','closed'] as $status)<option value="{{ $status }}" @selected($inquiry->status->value === $status)>{{ ucfirst($status) }}</option>@endforeach</select><textarea class="form-control form-control-sm mb-2" name="owner_notes" rows="2" placeholder="Private notes">{{ $inquiry->owner_notes }}</textarea><button class="btn btn-sm btn-primary w-100">Save</button></form></details></td>
        </tr>@empty<tr><td colspan="6" class="text-center text-muted py-5">No inquiries match these filters.</td></tr>@endforelse</tbody>
    </table></div><div class="card-footer bg-white">{{ $inquiries->links() }}</div></div>
</div>
@endsection
