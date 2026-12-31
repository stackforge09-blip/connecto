@extends('layouts.app')

@section('title', 'Edit '.$business->name)

@section('content')
<div class="container py-4">
    <div class="d-head">
        <div><h1>Edit business</h1><p class="text-muted mb-0">Update {{ $business->name }}’s listing details.</p></div>
        <a href="{{ route('admin.businesses.index') }}" class="btn btn-outline-secondary">Back to businesses</a>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger"><strong>Please check the form.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('admin.businesses.update', $business) }}" enctype="multipart/form-data" class="card border-0 shadow-sm">
        @csrf @method('PATCH')
        <div class="card-body p-4"><div class="row g-3">
            <div class="col-md-8"><label class="form-label" for="name">Business name *</label><input id="name" name="name" class="form-control" value="{{ old('name', $business->name) }}" required maxlength="180"></div>
            <div class="col-md-4"><label class="form-label" for="primary_category_id">Primary category *</label><select id="primary_category_id" name="primary_category_id" class="form-select js-edit-select" data-placeholder="Choose category" required><option value="">Choose category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) old('primary_category_id', $business->primary_category_id) === $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea id="description" name="description" class="form-control" rows="4" maxlength="5000">{{ old('description', $business->description) }}</textarea></div>
            <div class="col-md-6"><label class="form-label" for="state_id">State / Union Territory *</label><select id="state_id" name="state_id" class="form-select js-edit-select" data-placeholder="Choose state" required><option value="">Choose state</option>@foreach ($states as $state)<option value="{{ $state->id }}" @selected((int) old('state_id', $business->state_id) === $state->id)>{{ $state->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="city_id">City *</label><select id="city_id" name="city_id" class="form-select js-edit-select" data-placeholder="Choose city" required><option value="">Choose city</option>@foreach ($cities as $city)<option value="{{ $city->id }}" data-state="{{ $city->state_id }}" @selected((int) old('city_id', $business->city_id) === $city->id)>{{ $city->name }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-label" for="address_line_1">Address line 1 *</label><input id="address_line_1" name="address_line_1" class="form-control" value="{{ old('address_line_1', $business->address_line_1) }}" required maxlength="255"></div>
            <div class="col-md-4"><label class="form-label" for="landmark">Landmark</label><input id="landmark" name="landmark" class="form-control" value="{{ old('landmark', $business->landmark) }}" maxlength="180"></div>
            <div class="col-md-8"><label class="form-label" for="address_line_2">Address line 2</label><input id="address_line_2" name="address_line_2" class="form-control" value="{{ old('address_line_2', $business->address_line_2) }}" maxlength="255"></div>
            <div class="col-md-4"><label class="form-label" for="pincode">PIN code *</label><input id="pincode" name="pincode" class="form-control" value="{{ old('pincode', $business->pincode) }}" required inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6"></div>
            <div class="col-md-6"><label class="form-label" for="primary_phone">Business phone *</label><input id="primary_phone" name="primary_phone" class="form-control" value="{{ old('primary_phone', $business->primary_phone) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="whatsapp_number">WhatsApp number</label><input id="whatsapp_number" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $business->whatsapp_number) }}"></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control" value="{{ old('email', $business->email) }}"></div>
            <div class="col-md-6"><label class="form-label" for="website_url">Website</label><input id="website_url" name="website_url" type="url" class="form-control" value="{{ old('website_url', $business->website_url) }}" placeholder="https://"></div>
            <div class="col-md-4"><label class="form-label" for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" class="form-control" value="{{ old('latitude', $business->latitude) }}"></div>
            <div class="col-md-4"><label class="form-label" for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" class="form-control" value="{{ old('longitude', $business->longitude) }}"></div>
            <div class="col-md-4"><label class="form-label" for="average_rating">Starting rating</label><input id="average_rating" name="average_rating" type="number" step="0.01" min="0" max="5" class="form-control" value="{{ old('average_rating', $business->average_rating) }}"></div>
            <div class="col-md-6"><label class="form-label" for="verification_status">Verification status *</label><select id="verification_status" name="verification_status" class="form-select js-edit-select" required>@foreach (['unverified' => 'Unverified', 'pending' => 'Pending review', 'verified' => 'Verified and published', 'rejected' => 'Rejected'] as $value => $label)<option value="{{ $value }}" @selected(old('verification_status', $business->verification_status->value) === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="cover_image">Replace main business photo</label><input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" class="form-control"><div class="form-text">JPG, PNG or WebP, up to 4 MB.</div></div>
            <div class="col-12"><label class="form-label">Business hours</label><div class="row g-2">@foreach (['monday'=>'Monday','tuesday'=>'Tuesday','wednesday'=>'Wednesday','thursday'=>'Thursday','friday'=>'Friday','saturday'=>'Saturday','sunday'=>'Sunday'] as $key => $label)<div class="col-sm-6 col-lg-4"><label class="form-label small" for="hours-{{ $key }}">{{ $label }}</label><input id="hours-{{ $key }}" name="business_hours[{{ $key }}]" class="form-control" value="{{ old('business_hours.'.$key, $business->business_hours[$key] ?? '') }}" placeholder="9:00 AM – 7:00 PM"></div>@endforeach</div></div>
        </div></div>
        <div class="card-footer bg-white border-0 p-4 d-flex justify-content-between"><a href="{{ route('admin.businesses.index') }}" class="btn btn-outline-secondary">Cancel</a><button class="btn btn-primary px-4">Save changes</button></div>
    </form>
</div>
@endsection

@push('scripts')
<script>
jQuery(function ($) {
    $('.js-edit-select').each(function () {
        $(this).select2({ width: '100%', placeholder: $(this).data('placeholder'), minimumResultsForSearch: 0 });
    });
    const state = document.getElementById('state_id');
    const city = document.getElementById('city_id');
    function filterCities() {
        const selected = city.value;
        let selectedIsVisible = false;
        Array.from(city.options).forEach(function (option, index) {
            if (index === 0) return;
            const visible = !state.value || option.dataset.state === state.value;
            option.disabled = !visible;
            if (visible && option.value === selected) selectedIsVisible = true;
        });
        if (selected && !selectedIsVisible) city.value = '';
        $(city).trigger('change.select2');
    }
    $(state).on('change', filterCities);
    filterCities();
});
</script>
@endpush
