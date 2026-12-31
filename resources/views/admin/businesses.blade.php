@extends('layouts.app')

@section('title', 'Business management')

@section('content')
<div class="container py-4">
    <div class="d-head">
        <div><h1>Business management</h1></div>
        <a href="{{ route('admin.businesses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add business</a>
    </div>

    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->has('business_ids') || $errors->has('status'))<div class="alert alert-danger" role="alert">{{ $errors->first('business_ids') ?: $errors->first('status') }}</div>@endif

    <form class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-5"><label class="form-label" for="business-search">Search</label><input id="business-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Business, slug or owner email"></div>
            <div class="col-md-3"><label class="form-label" for="business-status-filter">Status</label><select id="business-status-filter" name="status" class="form-select"><option value="">All statuses</option>@foreach(['draft','pending_review','published','suspended','archived'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_',' ', $status)) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label" for="business-verification-filter">Verification</label><select id="business-verification-filter" name="verification_status" class="form-select"><option value="">All verification</option>@foreach(['unverified','pending','verified','rejected'] as $status)<option value="{{ $status }}" @selected(request('verification_status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-1"><button class="btn btn-primary w-100">Go</button></div>
        </div>
    </form>

    <form id="bulk-delete-businesses" method="POST" action="{{ route('admin.businesses.bulk-destroy') }}" onsubmit="const count = document.querySelectorAll('.business-row-select:checked').length; return count > 0 && confirm(`Delete ${count} selected business listing(s)?`);">@csrf @method('DELETE')</form>
    <div class="d-flex justify-content-end mb-2">
        <button type="submit" form="bulk-delete-businesses" class="btn btn-outline-danger" disabled id="bulk-delete-button" aria-label="Delete selected businesses" title="Delete selected businesses"><i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete selected businesses</span></button>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0 d-stack">
                <thead class="table-light"><tr>
                    <th scope="col"><input type="checkbox" class="form-check-input" id="select-all-businesses" aria-label="Select all businesses on this page"></th>
                    <th scope="col" class="text-nowrap">Sr. No.</th><th>Business</th><th>Owner</th><th>Location</th><th>Status</th><th>Verification</th><th scope="col" class="text-nowrap">Actions</th>
                </tr></thead>
                <tbody>
                @forelse($businesses as $business)
                    <tr>
                        <td><input type="checkbox" class="form-check-input business-row-select" name="business_ids[]" value="{{ $business->id }}" form="bulk-delete-businesses" aria-label="Select {{ $business->name }}"></td>
                        <td class="text-secondary">{{ $businesses->firstItem() + $loop->index }}</td>
                        <td><div class="fw-semibold">{{ $business->name }}</div><div class="small text-muted">/{{ $business->slug }}</div></td>
                        <td data-label="Owner"><div class="fw-semibold">{{ $business->owner?->name ?? '—' }}</div><div class="small text-muted">{{ $business->owner?->email }}</div></td>
                        <td data-label="Location">{{ $business->city?->name }}, {{ $business->state?->name }}</td>
                        <td data-label="Status">@include('layouts.status', ['value' => $business->status->value])</td>
                        <td data-label="Verification">@include('layouts.status', ['value' => $business->verification_status->value])</td>
                        <td data-label="Actions">
                            <div class="d-flex align-items-center gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.businesses.show', $business) }}" aria-label="Review {{ $business->name }}" title="Review"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                <a class="btn btn-sm btn-primary" href="{{ route('admin.businesses.edit', $business) }}" aria-label="Edit {{ $business->name }}" title="Edit"><i class="bi bi-pencil-square" aria-hidden="true"></i></a>
                                @if ($business->status->value === 'published' || ($business->status->value === 'suspended' && $business->verification_status->value === 'verified'))
                                    <form method="POST" action="{{ route('admin.businesses.availability', $business) }}" onsubmit="return confirm('{{ $business->status->value === 'published' ? 'Deactivate' : 'Activate' }} this business listing?')">@csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="{{ $business->status->value === 'published' ? 'Deactivate' : 'Activate' }} {{ $business->name }}" title="{{ $business->status->value === 'published' ? 'Deactivate' : 'Activate' }}"><i class="bi {{ $business->status->value === 'published' ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i></button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled aria-label="Cannot activate {{ $business->name }} until it is verified and published" title="Only verified, published or suspended listings can change availability"><i class="bi bi-toggle-off" aria-hidden="true"></i></button>
                                @endif
                                <form method="POST" action="{{ route('admin.businesses.destroy', $business) }}" onsubmit="return confirm('Delete this business listing?')">@csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $business->name }}" title="Delete"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No businesses found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $businesses->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('select-all-businesses');
    const rowChecks = Array.from(document.querySelectorAll('.business-row-select'));
    const bulkButton = document.getElementById('bulk-delete-button');
    function updateBulkControls() {
        const selectedCount = rowChecks.filter((checkbox) => checkbox.checked).length;
        bulkButton.disabled = selectedCount === 0;
        selectAll.checked = rowChecks.length > 0 && selectedCount === rowChecks.length;
        selectAll.indeterminate = selectedCount > 0 && selectedCount < rowChecks.length;
    }
    selectAll?.addEventListener('change', function () {
        rowChecks.forEach((checkbox) => { checkbox.checked = selectAll.checked; });
        updateBulkControls();
    });
    rowChecks.forEach((checkbox) => checkbox.addEventListener('change', updateBulkControls));
    updateBulkControls();
});
</script>
@endpush
