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

        <form method="POST" action="{{ route('admin.businesses.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-shop" aria-hidden="true"></i></span><span class="fw-bold">Business profile</span><div class="small text-muted mt-2">Use the public-facing name and a readable, permanent URL slug.</div></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-8"><label class="form-label" for="name">Business name *</label><input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required maxlength="180">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-4"><label class="form-label" for="slug-preview">Public URL</label><div class="input-group"><span class="input-group-text">/business/</span><input id="slug-preview" class="form-control" value="{{ old('name') ? (\Illuminate\Support\Str::slug(old('name')) ?: 'business') : '' }}" readonly aria-describedby="slug-help"></div><div id="slug-help" class="form-text">Generated automatically from the business name.</div></div>
                            <div class="col-12"><label class="form-label" for="description">Description</label><textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" maxlength="5000">{{ old('description') }}</textarea></div>
                            <div class="col-12">
                                <label class="form-label" for="cover_image">Main business photo <span class="text-muted fw-normal">(optional)</span></label>
                                <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('cover_image') is-invalid @enderror">
                                @error('cover_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">JPG, PNG or WebP, up to 4 MB. Crop it to 4:3 so it fits directory cards.</div>
                                <div id="cover-preview-wrap" class="mt-3 d-none">
                                    <img id="cover-preview" class="img-fluid rounded border" alt="Cropped business photo preview" style="max-height:220px; object-fit:cover;">
                                    <div class="mt-2"><button id="cover-crop-again" type="button" class="btn btn-sm btn-outline-primary">Adjust crop</button></div>
                                </div>
                            </div>
                            <div class="col-md-6"><label class="form-label" for="primary_category_id">Primary category *</label><select id="primary_category_id" name="primary_category_id" class="form-select js-searchable-select" data-placeholder="Choose category" required><option value="">Choose category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('primary_category_id') == $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>@endforeach</select></div>
                            <div class="col-md-6">
                                <label class="form-label" for="owner_mode">Listing owner *</label>
                                <select id="owner_mode" name="owner_mode" class="form-select js-searchable-select @error('owner_mode') is-invalid @enderror">
                                    <option value="existing" @selected(old('owner_mode', 'existing') === 'existing')>Choose existing owner</option>
                                    <option value="new" @selected(old('owner_mode') === 'new')>Add a new owner</option>
                                </select>
                                @error('owner_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div id="existing-owner-fields" class="mt-2"><label class="form-label small" for="owner_id">Existing business owner</label><select id="owner_id" name="owner_id" class="form-select js-searchable-select @error('owner_id') is-invalid @enderror" data-placeholder="Assign business owner"><option value="">Assign business owner</option>@foreach ($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id') == $owner->id)>{{ $owner->name }} · {{ $owner->email }}</option>@endforeach</select>@error('owner_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div id="new-owner-fields" class="mt-3" hidden>
                                    <div class="row g-2">
                                        <div class="col-12"><label class="form-label small" for="new_owner_name">Owner name</label><input id="new_owner_name" name="new_owner_name" value="{{ old('new_owner_name') }}" class="form-control @error('new_owner_name') is-invalid @enderror" maxlength="120">@error('new_owner_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                        <div class="col-12"><label class="form-label small" for="new_owner_email">Owner email</label><input id="new_owner_email" name="new_owner_email" value="{{ old('new_owner_email') }}" class="form-control @error('new_owner_email') is-invalid @enderror" type="email" maxlength="191">@error('new_owner_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                        <div class="col-12"><label class="form-label small" for="new_owner_phone">Owner phone</label><input id="new_owner_phone" name="new_owner_phone" value="{{ old('new_owner_phone') }}" class="form-control @error('new_owner_phone') is-invalid @enderror" inputmode="tel" placeholder="+91 98765 43210">@error('new_owner_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                    </div>
                                    <div class="form-text">We’ll email them a verification link and a link to set their password.</div>
                                </div>
                            </div>
                        </div></div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header p-4"><span class="text-primary me-2"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><span class="fw-bold">Location</span><div class="small text-muted mt-2">Choose the state first; the city list will narrow to matching locations.</div></div>
                        <div class="card-body p-4"><div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="state_id">State / Union Territory *</label><select id="state_id" name="state_id" class="form-select js-searchable-select" data-placeholder="Choose state" required><option value="">Choose state</option>@foreach ($states as $state)<option value="{{ $state->id }}" @selected(old('state_id') == $state->id)>{{ $state->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label" for="city_id">City *</label><select id="city_id" name="city_id" class="form-select js-searchable-select" data-placeholder="Choose city" required><option value="">Choose city</option>@foreach ($cities as $city)<option value="{{ $city->id }}" data-state="{{ $city->state_id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>@endforeach</select></div>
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
                        <label class="form-label" for="verification_status">Verification status *</label><select id="verification_status" name="verification_status" class="form-select js-searchable-select mb-2" required><option value="unverified" @selected(old('verification_status', 'pending') === 'unverified')>Unverified</option><option value="pending" @selected(old('verification_status', 'pending') === 'pending')>Pending review</option><option value="verified" @selected(old('verification_status') === 'verified')>Verified & publish</option></select><div class="small text-muted">Verified listings publish immediately; other listings enter the review queue.</div>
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

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<style>
    .select2-container--default .select2-selection--single { min-height: 2.9rem; border: 1px solid #adb8cc; border-radius: 10px; background: #fff; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { padding: .65rem 2.5rem .65rem .8rem; color: #17233c; line-height: 1.5rem; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { top: .65rem; right: .55rem; }
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single { border-color: #1648c0; box-shadow: 0 0 0 3px rgb(22 72 192 / 16%); }
    .select2-dropdown { border-color: #adb8cc; border-radius: 8px; overflow: hidden; z-index: 1060; }
    .select2-results__options { max-height: 16rem !important; overflow-y: auto; overscroll-behavior: contain; }
    .select2-search--dropdown { padding: .5rem; }
    .select2-search--dropdown .select2-search__field { min-height: 2.5rem; padding: .5rem .7rem; border: 1px solid #adb8cc; border-radius: 6px; }
    .select2-results__option { padding: .55rem .75rem; }
    .select2-results__option--highlighted[aria-selected] { background: #1648c0; }
</style>
@endpush

@push('scripts')
<script>
jQuery(function ($) {
    $('.js-searchable-select').each(function () {
        $(this).select2({
            width: '100%',
            placeholder: $(this).data('placeholder'),
            minimumResultsForSearch: 0
        });
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ownerMode = document.getElementById('owner_mode');
    const existingOwnerFields = document.getElementById('existing-owner-fields');
    const newOwnerFields = document.getElementById('new-owner-fields');
    const ownerId = document.getElementById('owner_id');
    function updateOwnerFields() {
        const creating = ownerMode.value === 'new';
        existingOwnerFields.hidden = creating;
        newOwnerFields.hidden = !creating;
        ownerId.required = !creating;
        newOwnerFields.querySelectorAll('input').forEach(input => input.required = creating);
    }
    ownerMode.addEventListener('change', updateOwnerFields);
    updateOwnerFields();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const name = document.getElementById('name');
    const slugPreview = document.getElementById('slug-preview');
    function updateSlugPreview() {
        const slug = name.value.trim().toLowerCase()
            .normalize('NFKD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 200).replace(/-+$/g, '');
        slugPreview.value = slug || (name.value.trim() ? 'business' : '');
    }
    name.addEventListener('input', updateSlugPreview);
    updateSlugPreview();
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('cover_image');
    const previewWrap = document.getElementById('cover-preview-wrap');
    const preview = document.getElementById('cover-preview');
    const recrop = document.getElementById('cover-crop-again');
    let cropper;
    let sourceFile;
    let modal;

    const dialog = document.createElement('div');
    dialog.className = 'modal fade';
    dialog.tabIndex = -1;
    dialog.setAttribute('aria-labelledby', 'coverCropTitle');
    dialog.setAttribute('aria-hidden', 'true');
    dialog.innerHTML = '<div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="coverCropTitle">Crop business photo</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div style="max-height:65vh"><img alt="Selected business photo to crop" style="display:block;max-width:100%"></div><p class="small text-muted mt-2 mb-0">Drag the image to position it, then zoom or resize the crop area.</p></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-primary" data-save-crop>Use cropped image</button></div></div></div>';
    document.body.appendChild(dialog);
    modal = new bootstrap.Modal(dialog);
    const cropImage = dialog.querySelector('img');

    function openCrop(file) {
        if (typeof Cropper === 'undefined') {
            window.alert('The image crop tool could not load. Please refresh the page and try again.');
            input.value = '';
            return;
        }
        sourceFile = file;
        cropImage.src = URL.createObjectURL(file);
        modal.show();
    }

    dialog.addEventListener('shown.bs.modal', function () {
        cropper?.destroy();
        cropper = new Cropper(cropImage, { aspectRatio: 4 / 3, viewMode: 1, autoCropArea: 1, responsive: true, background: false });
    });
    dialog.addEventListener('hidden.bs.modal', function () {
        cropper?.destroy();
        cropper = null;
        URL.revokeObjectURL(cropImage.src);
    });
    dialog.querySelector('[data-save-crop]').addEventListener('click', function () {
        if (!cropper) return;
        cropper.getCroppedCanvas({ width: 1600, height: 1200, imageSmoothingQuality: 'high' }).toBlob(function (blob) {
            if (!blob) return;
            const cropped = new File([blob], (sourceFile.name.replace(/\.[^.]+$/, '') || 'business-cover') + '.jpg', { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(cropped);
            input.files = transfer.files;
            preview.src = URL.createObjectURL(blob);
            previewWrap.classList.remove('d-none');
            modal.hide();
        }, 'image/jpeg', 0.88);
    });
    input.addEventListener('change', function () {
        const file = input.files?.[0];
        if (!file) { previewWrap.classList.add('d-none'); return; }
        if (file.size > 4 * 1024 * 1024) { input.value = ''; previewWrap.classList.add('d-none'); return; }
        openCrop(file);
    });
    recrop.addEventListener('click', function () { if (input.files?.[0]) openCrop(input.files[0]); });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const state = document.getElementById('state_id');
    const city = document.getElementById('city_id');
    function filterCities() {
        const stateId = state.value;
        const selected = city.value;
        let visibleSelected = false;
        Array.from(city.options).forEach(function (option, index) {
            if (index === 0) return;
            const visible = !stateId || option.dataset.state === stateId;
            option.disabled = !visible;
            if (visible && option.value === selected) visibleSelected = true;
        });
        if (selected && !visibleSelected) city.value = '';
        $(city).trigger('change.select2');
    }
    state.addEventListener('change', filterCities);
    filterCities();
});
</script>
@endpush
