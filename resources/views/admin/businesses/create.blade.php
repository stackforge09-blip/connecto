@extends('layouts.app')

@section('title', 'Add Business | Super Admin')

@section('content')
<div class="py-4">
    <div class="container">
        <div class="d-head">
            <div>
                <h1>Add a business</h1>
                <p class="text-muted mb-0">Create a verified or review-pending listing for the HelpConnect directory.</p>
            </div>
            <a href="{{ route('admin.businesses.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to businesses</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger border-0" role="alert">
                <div class="fw-bold mb-1">Please review the highlighted fields.</div>
                <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.businesses.store') }}">
            @csrf
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-shop" aria-hidden="true"></i></span><span class="fw-bold">Business profile</span><div class="small text-muted mt-2">Use the public-facing name and a readable, permanent URL slug.</div></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-8"><label class="form-label" for="name">Business name *</label><input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required maxlength="180">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-4"><label class="form-label" for="slug">URL slug *</label><input id="slug" name="slug" value="{{ old('slug') }}" class="form-control @error('slug') is-invalid @enderror" required maxlength="200" pattern="[a-z0-9-]+">@error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-12"><label class="form-label" for="description">Description</label><textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" maxlength="5000">{{ old('description') }}</textarea></div>
                            <div class="col-md-6"><label class="form-label" for="primary_category_id">Primary category *</label><select id="primary_category_id" name="primary_category_id" class="form-select" required><option value="">Choose category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('primary_category_id') == $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label" for="owner_id">Listing owner *</label><select id="owner_id" name="owner_id" class="form-select" required><option value="">Assign business owner</option>@foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id') == $owner->id)>{{ $owner->name }} · {{ $owner->email }}</option>@endforeach</select></div>
                        </div></div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><span class="fw-bold">Location</span><div class="small text-muted mt-2">Choose the state first; the city list will narrow to matching locations.</div></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="state_id">State / Union Territory *</label><select id="state_id" name="state_id" class="form-select" required><option value="">Choose state</option>@foreach ($states as $state)<option value="{{ $state->id }}" @selected(old('state_id') == $state->id)>{{ $state->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label" for="city_id">City *</label><select id="city_id" name="city_id" class="form-select" required><option value="">Choose city</option>@foreach ($cities as $city)<option value="{{ $city->id }}" data-state="{{ $city->state_id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>@endforeach</select></div>
                            <div class="col-md-8"><label class="form-label" for="address_line_1">Address line 1 *</label><input id="address_line_1" name="address_line_1" value="{{ old('address_line_1') }}" class="form-control" required maxlength="255"></div>
                            <div class="col-md-4"><label class="form-label" for="landmark">Landmark</label><input id="landmark" name="landmark" value="{{ old('landmark') }}" class="form-control" maxlength="180"></div>
                            <div class="col-md-8"><label class="form-label" for="address_line_2">Address line 2</label><input id="address_line_2" name="address_line_2" value="{{ old('address_line_2') }}" class="form-control" maxlength="255"></div>
                            <div class="col-md-4"><label class="form-label" for="pincode">Indian PIN code *</label><input id="pincode" name="pincode" value="{{ old('pincode') }}" class="form-control" required inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6"></div>
                            <div class="col-md-6"><label class="form-label" for="latitude">Latitude</label><input id="latitude" name="latitude" value="{{ old('latitude') }}" class="form-control" type="number" step="any" min="-90" max="90"></div>
                            <div class="col-md-6"><label class="form-label" for="longitude">Longitude</label><input id="longitude" name="longitude" value="{{ old('longitude') }}" class="form-control" type="number" step="any" min="-180" max="180"></div>
                        </div></div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-telephone" aria-hidden="true"></i></span><span class="fw-bold">Contact details</span></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="primary_phone">Business phone *</label><input id="primary_phone" name="primary_phone" value="{{ old('primary_phone', '+91 ') }}" class="form-control" required placeholder="+91 98765 43210"></div>
                            <div class="col-md-6"><label class="form-label" for="whatsapp_number">WhatsApp number</label><input id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}" class="form-control" placeholder="+91 98765 43210"></div>
                            <div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" name="email" value="{{ old('email') }}" class="form-control" type="email"></div>
                            <div class="col-md-6"><label class="form-label" for="website_url">Website</label><input id="website_url" name="website_url" value="{{ old('website_url') }}" class="form-control" type="url" placeholder="https://example.in"></div>
                        </div></div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card mb-4"><div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-shield-check" aria-hidden="true"></i></span><span class="fw-bold">Publishing controls</span></div><div class="card-body p-4">
                        <label class="form-label" for="verification_status">Verification status *</label><select id="verification_status" name="verification_status" class="form-select mb-2" required><option value="unverified" @selected(old('verification_status', 'pending') === 'unverified')>Unverified</option><option value="pending" @selected(old('verification_status', 'pending') === 'pending')>Pending review</option><option value="verified" @selected(old('verification_status') === 'verified')>Verified & publish</option></select><div class="small text-muted">Verified listings publish immediately; other listings enter the review queue.</div>
                    </div></div>
                    <div class="card mb-4"><div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-clock" aria-hidden="true"></i></span><span class="fw-bold">Business hours</span></div><div class="card-body p-4">@foreach (['monday'=>'Monday','tuesday'=>'Tuesday','wednesday'=>'Wednesday','thursday'=>'Thursday','friday'=>'Friday','saturday'=>'Saturday','sunday'=>'Sunday'] as $key => $label)<div class="input-group input-group-sm mb-2"><span class="input-group-text bg-light" style="width:92px">{{ $label }}</span><input name="business_hours[{{ $key }}]" value="{{ old('business_hours.'.$key) }}" class="form-control" placeholder="9:00 AM – 7:00 PM"></div>@endforeach</div></div>
                    <div class="card mb-4"><div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-star" aria-hidden="true"></i></span><span class="fw-bold">Directory rating</span></div><div class="card-body p-4"><label class="form-label" for="average_rating">Starting rating</label><input id="average_rating" name="average_rating" value="{{ old('average_rating', '0') }}" class="form-control" type="number" step="0.01" min="0" max="5"><div class="small text-muted mt-2">Only use a rating backed by an approved moderation decision.</div></div></div>
                    <div class="d-grid gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create business listing</button><a href="{{ route('admin.businesses.index') }}" class="btn btn-light">Cancel</a></div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const state = document.getElementById('state_id');
    const city = document.getElementById('city_id');
    const selected = city.value;
    function filterCities() {
        const stateId = state.value;
        let visibleSelected = false;
        Array.from(city.options).forEach(function (option, index) {
            if (index === 0) return;
            const visible = !stateId || option.dataset.state === stateId;
            option.hidden = !visible;
            if (visible && option.value === selected) visibleSelected = true;
        });
        if (!visibleSelected && city.options[city.selectedIndex]?.hidden) city.value = '';
    }
    state.addEventListener('change', filterCities);
    filterCities();
});
</script>
@endpush
