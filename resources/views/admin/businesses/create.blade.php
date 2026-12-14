@extends('layouts.app')

@section('title', 'Add Business | Super Admin')

@push('styles')
<style>
    :root { --hc-primary: #155EEF; --hc-ink: #142B45; --hc-cloud: #F3F7FC; --hc-border: #D9E2F0; }
    .hc-admin-shell { background: var(--hc-cloud); min-height: calc(100vh - 76px); }
    .hc-admin-card { border: 1px solid var(--hc-border); border-radius: 14px; box-shadow: 0 12px 32px rgba(20,43,69,.06); }
    .hc-admin-card .card-header { background: #fff; border-bottom: 1px solid var(--hc-border); border-radius: 14px 14px 0 0; }
    .hc-form-label { color: var(--hc-ink); font-size: .84rem; font-weight: 700; margin-bottom: .45rem; }
    .hc-form-control, .hc-form-control:focus { border-radius: 10px; border-color: var(--hc-border); box-shadow: none; }
    .hc-form-control:focus { border-color: var(--hc-primary); box-shadow: 0 0 0 .2rem rgba(21,94,239,.12); }
    .hc-section-icon { align-items: center; background: #E9F0FF; border-radius: 10px; color: var(--hc-primary); display: inline-flex; height: 34px; justify-content: center; width: 34px; }
    .hc-submit { background: var(--hc-primary); border: 0; border-radius: 10px; box-shadow: 0 8px 16px rgba(21,94,239,.2); font-weight: 700; padding: .72rem 1.2rem; }
    .hc-submit:hover { background: #0D4CC7; }
</style>
@endpush

@section('content')
<div class="hc-admin-shell py-4 py-lg-5">
    <div class="container-xl">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
            <div>
                <div class="text-uppercase small fw-bold text-primary mb-2">Super Admin · Directory</div>
                <h1 class="h2 fw-bold mb-1" style="color:#142B45">Add a business</h1>
                <p class="text-muted mb-0">Create a verified or review-pending listing for the HelpConnect directory.</p>
            </div>
            <a href="{{ route('admin.businesses.index') }}" class="btn btn-outline-secondary rounded-3"><i data-lucide="arrow-left" class="me-1"></i>Back to businesses</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger hc-admin-card border-0" role="alert">
                <div class="fw-bold mb-1">Please review the highlighted fields.</div>
                <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.businesses.store') }}">
            @csrf
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card hc-admin-card mb-4">
                        <div class="card-header p-4"><span class="hc-section-icon me-2"><i data-lucide="store"></i></span><span class="fw-bold">Business profile</span><div class="small text-muted mt-2">Use the public-facing name and a readable, permanent URL slug.</div></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-8"><label class="hc-form-label" for="name">Business name *</label><input id="name" name="name" value="{{ old('name') }}" class="form-control hc-form-control @error('name') is-invalid @enderror" required maxlength="180">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-4"><label class="hc-form-label" for="slug">URL slug *</label><input id="slug" name="slug" value="{{ old('slug') }}" class="form-control hc-form-control @error('slug') is-invalid @enderror" required maxlength="200" pattern="[a-z0-9-]+">@error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-12"><label class="hc-form-label" for="description">Description</label><textarea id="description" name="description" rows="4" class="form-control hc-form-control @error('description') is-invalid @enderror" maxlength="5000">{{ old('description') }}</textarea></div>
                            <div class="col-md-6"><label class="hc-form-label" for="primary_category_id">Primary category *</label><select id="primary_category_id" name="primary_category_id" class="form-select hc-form-control" required><option value="">Choose category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('primary_category_id') == $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="hc-form-label" for="owner_id">Listing owner *</label><select id="owner_id" name="owner_id" class="form-select hc-form-control" required><option value="">Assign business owner</option>@foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id') == $owner->id)>{{ $owner->name }} · {{ $owner->email }}</option>@endforeach</select></div>
                        </div></div>
                    </div>

                    <div class="card hc-admin-card mb-4">
                        <div class="card-header p-4"><span class="hc-section-icon me-2"><i data-lucide="map-pin"></i></span><span class="fw-bold">Location</span><div class="small text-muted mt-2">Choose the state first; the city list will narrow to matching locations.</div></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-6"><label class="hc-form-label" for="state_id">State / Union Territory *</label><select id="state_id" name="state_id" class="form-select hc-form-control" required><option value="">Choose state</option>@foreach ($states as $state)<option value="{{ $state->id }}" @selected(old('state_id') == $state->id)>{{ $state->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="hc-form-label" for="city_id">City *</label><select id="city_id" name="city_id" class="form-select hc-form-control" required><option value="">Choose city</option>@foreach ($cities as $city)<option value="{{ $city->id }}" data-state="{{ $city->state_id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>@endforeach</select></div>
                            <div class="col-md-8"><label class="hc-form-label" for="address_line_1">Address line 1 *</label><input id="address_line_1" name="address_line_1" value="{{ old('address_line_1') }}" class="form-control hc-form-control" required maxlength="255"></div>
                            <div class="col-md-4"><label class="hc-form-label" for="landmark">Landmark</label><input id="landmark" name="landmark" value="{{ old('landmark') }}" class="form-control hc-form-control" maxlength="180"></div>
                            <div class="col-md-8"><label class="hc-form-label" for="address_line_2">Address line 2</label><input id="address_line_2" name="address_line_2" value="{{ old('address_line_2') }}" class="form-control hc-form-control" maxlength="255"></div>
                            <div class="col-md-4"><label class="hc-form-label" for="pincode">Indian PIN code *</label><input id="pincode" name="pincode" value="{{ old('pincode') }}" class="form-control hc-form-control" required inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6"></div>
                            <div class="col-md-6"><label class="hc-form-label" for="latitude">Latitude</label><input id="latitude" name="latitude" value="{{ old('latitude') }}" class="form-control hc-form-control" type="number" step="any" min="-90" max="90"></div>
                            <div class="col-md-6"><label class="hc-form-label" for="longitude">Longitude</label><input id="longitude" name="longitude" value="{{ old('longitude') }}" class="form-control hc-form-control" type="number" step="any" min="-180" max="180"></div>
                        </div></div>
                    </div>

                    <div class="card hc-admin-card mb-4">
                        <div class="card-header p-4"><span class="hc-section-icon me-2"><i data-lucide="phone"></i></span><span class="fw-bold">Contact details</span></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-6"><label class="hc-form-label" for="primary_phone">Business phone *</label><input id="primary_phone" name="primary_phone" value="{{ old('primary_phone', '+91 ') }}" class="form-control hc-form-control" required placeholder="+91 98765 43210"></div>
                            <div class="col-md-6"><label class="hc-form-label" for="whatsapp_number">WhatsApp number</label><input id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}" class="form-control hc-form-control" placeholder="+91 98765 43210"></div>
                            <div class="col-md-6"><label class="hc-form-label" for="email">Email</label><input id="email" name="email" value="{{ old('email') }}" class="form-control hc-form-control" type="email"></div>
                            <div class="col-md-6"><label class="hc-form-label" for="website_url">Website</label><input id="website_url" name="website_url" value="{{ old('website_url') }}" class="form-control hc-form-control" type="url" placeholder="https://example.in"></div>
                        </div></div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card hc-admin-card mb-4"><div class="card-header p-4"><span class="hc-section-icon me-2"><i data-lucide="shield-check"></i></span><span class="fw-bold">Publishing controls</span></div><div class="card-body p-4">
                        <label class="hc-form-label" for="verification_status">Verification status *</label><select id="verification_status" name="verification_status" class="form-select hc-form-control mb-2" required><option value="unverified" @selected(old('verification_status', 'pending') === 'unverified')>Unverified</option><option value="pending" @selected(old('verification_status', 'pending') === 'pending')>Pending review</option><option value="verified" @selected(old('verification_status') === 'verified')>Verified & publish</option></select><div class="small text-muted">Verified listings publish immediately; other listings enter the review queue.</div>
                    </div></div>
                    <div class="card hc-admin-card mb-4"><div class="card-header p-4"><span class="hc-section-icon me-2"><i data-lucide="clock-3"></i></span><span class="fw-bold">Business hours</span></div><div class="card-body p-4">@foreach (['monday'=>'Monday','tuesday'=>'Tuesday','wednesday'=>'Wednesday','thursday'=>'Thursday','friday'=>'Friday','saturday'=>'Saturday','sunday'=>'Sunday'] as $key => $label)<div class="input-group input-group-sm mb-2"><span class="input-group-text bg-light" style="width:92px">{{ $label }}</span><input name="business_hours[{{ $key }}]" value="{{ old('business_hours.'.$key) }}" class="form-control hc-form-control" placeholder="9:00 AM – 7:00 PM"></div>@endforeach</div></div>
                    <div class="card hc-admin-card mb-4"><div class="card-header p-4"><span class="hc-section-icon me-2"><i data-lucide="star"></i></span><span class="fw-bold">Directory rating</span></div><div class="card-body p-4"><label class="hc-form-label" for="average_rating">Starting rating</label><input id="average_rating" name="average_rating" value="{{ old('average_rating', '0') }}" class="form-control hc-form-control" type="number" step="0.01" min="0" max="5"><div class="small text-muted mt-2">Only use a rating backed by an approved moderation decision.</div></div></div>
                    <div class="d-grid gap-2"><button class="btn btn-primary hc-submit" type="submit"><i data-lucide="plus" class="me-1"></i>Create business listing</button><a href="{{ route('admin.businesses.index') }}" class="btn btn-light rounded-3">Cancel</a></div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/lucide@latest"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.lucide) window.lucide.createIcons();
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
