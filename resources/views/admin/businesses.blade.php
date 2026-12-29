@extends('layouts.app')

@section('title', 'Business management')

@section('content')
<div class="container py-4">
    <div class="d-head">
        <div><h1>Business management</h1></div>
        <div class="d-flex gap-2"><a href="{{ route('admin.businesses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add business</a></div>
    </div>
    <form class="card border-0 shadow-sm mb-4"><div class="card-body row g-3 align-items-end"><div class="col-md-5"><label class="form-label">Search</label><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Business, slug or owner email"></div><div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All statuses</option>@foreach(['draft','pending_review','published','suspended','archived'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_',' ', $status)) }}</option>@endforeach</select></div><div class="col-md-3"><label class="form-label">Verification</label><select name="verification_status" class="form-select"><option value="">All verification</option>@foreach(['unverified','pending','verified','rejected'] as $status)<option value="{{ $status }}" @selected(request('verification_status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div><div class="col-md-1"><button class="btn btn-primary w-100">Go</button></div></div></form>
    <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0 d-stack"><thead class="table-light"><tr><th scope="col" class="text-nowrap">Sr. No.</th><th>Business</th><th>Owner</th><th>Location</th><th>Status</th><th>Verification</th><th></th></tr></thead><tbody>@forelse($businesses as $business)<tr><td class="text-secondary">{{ $businesses->firstItem() + $loop->index }}</td><td><div class="fw-semibold">{{ $business->name }}</div><div class="small text-muted">/{{ $business->slug }}</div></td><td data-label="Owner">{{ $business->owner?->email }}</td><td data-label="Location">{{ $business->city?->name }}, {{ $business->state?->name }}</td><td data-label="Status">@include('layouts.status', ['value' => $business->status->value])</td><td data-label="Verification">@include('layouts.status', ['value' => $business->verification_status->value])</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.businesses.show', $business) }}">Review</a></td></tr>@empty<tr><td colspan="7" class="text-center text-muted py-5">No businesses found.</td></tr>@endforelse</tbody></table></div><div class="card-footer bg-white">{{ $businesses->links() }}</div></div>
</div>
@endsection
