@extends('layouts.app')

@section('title', 'List your business - HelpConnect')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="mx-auto" style="max-width: 960px">
        <div class="d-head">
            <div><h1>Build your business listing</h1><p class="text-muted mb-0">Step {{ $step }} of 6 · Your progress is saved automatically.</p></div>
            <a href="{{ route('business.dashboard') }}" class="btn btn-outline-secondary">Save &amp; exit</a>
        </div>
        <ol class="d-steps list-unstyled">
            @foreach (['Owner', 'Business', 'Category', 'Address', 'Contact', 'Membership'] as $index => $label)
                <li @class(['is-done' => $index + 1 < $step, 'is-now' => $index + 1 === $step]) @if ($index + 1 === $step) aria-current="step" @endif>{{ $label }}</li>
            @endforeach
        </ol>

        @if($errors->any())<div class="alert alert-danger"><strong>Please check the form.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <form method="POST" enctype="multipart/form-data" action="{{ route('business.onboarding.save', [$onboarding, $step]) }}" class="card border-0 shadow-sm">
            @csrf <div class="card-body p-4 p-lg-5">
            @if($step === 1)
                <h2 class="h4 fw-bold">Confirm your owner account</h2><p class="text-muted">These details help customers and our verification team reach you.</p>
                <div class="row g-3"><div class="col-md-6"><label class="form-label">Owner name</label><input name="owner_name" class="form-control" value="{{ old('owner_name', $data['owner_name'] ?? auth()->user()->name) }}" required></div><div class="col-md-6"><label class="form-label">Account email</label><input type="email" name="owner_email" class="form-control" value="{{ old('owner_email', $data['owner_email'] ?? auth()->user()->email) }}" required></div><div class="col-md-6"><label class="form-label">Owner phone</label><input name="owner_phone" class="form-control" value="{{ old('owner_phone', $data['owner_phone'] ?? auth()->user()->phone) }}" required></div></div>
            @elseif($step === 2)
                <h2 class="h4 fw-bold">Tell customers about your business</h2><div class="row g-3"><div class="col-12"><label class="form-label">Business name</label><input name="name" class="form-control form-control-lg" value="{{ old('name', $data['name'] ?? '') }}" required></div><div class="col-12"><label class="form-label">Short tagline <span class="text-muted">(optional)</span></label><input name="tagline" class="form-control" value="{{ old('tagline', $data['tagline'] ?? '') }}"></div><div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="6" required>{{ old('description', $data['description'] ?? '') }}</textarea><div class="form-text">Share what makes your business useful and trustworthy.</div></div>
                    <div class="col-12 mt-4"><div class="d-upload-heading"><div><h3 class="h6 fw-bold mb-1">Add your business images</h3><p class="text-muted small mb-0">A logo and a clear photo help customers recognise your business.</p></div><i class="bi bi-images" aria-hidden="true"></i></div></div>
                    <div class="col-md-6"><div class="d-upload-card"><label for="business-logo" class="form-label"><i class="bi bi-shop me-1" aria-hidden="true"></i>Business logo <span class="text-muted fw-normal">(optional)</span></label>@if (!empty($data['logo_path']))<div class="d-upload-current"><img src="{{ Storage::url($data['logo_path']) }}" alt="Current business logo"><span>Current logo · choose a file to replace it</span></div>@endif<input id="business-logo" type="file" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp"><div class="form-text">PNG, JPG, or WebP · up to 2 MB</div></div></div>
                    <div class="col-md-6"><div class="d-upload-card"><label for="business-cover" class="form-label"><i class="bi bi-card-image me-1" aria-hidden="true"></i>Main business photo <span class="text-muted fw-normal">(optional)</span></label>@if (!empty($data['cover_image_path']))<div class="d-upload-current"><img src="{{ Storage::url($data['cover_image_path']) }}" alt="Current business photo"><span>Current photo · choose a file to replace it</span></div>@endif<input id="business-cover" type="file" name="cover_image" class="form-control" accept="image/jpeg,image/png,image/webp"><div class="form-text">PNG, JPG, or WebP · up to 4 MB</div></div></div>
                </div>
            @elseif($step === 3)
                <section class="onboarding-categories">
                    <h2 class="h4 fw-bold">Choose your categories</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="onboarding-primary-category">Primary category</label>
                            <select id="onboarding-primary-category" name="primary_category_id" class="form-select js-category-select" data-placeholder="Choose category" required>
                                <option value="">Choose category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((int) old('primary_category_id', $data['primary_category_id'] ?? 0) === $category->id)>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="onboarding-additional-categories">Additional categories</label>
                            <select id="onboarding-additional-categories" name="additional_category_ids[]" class="form-select js-category-select" data-placeholder="Search and choose categories" multiple>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected(in_array($category->id, old('additional_category_ids', $data['additional_category_ids'] ?? [])))>{{ $category->parent_id ? '↳ ' : '' }}{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Search by name and select all categories that apply.</div>
                        </div>
                    </div>
                </section>
            @elseif($step === 4)
                <h2 class="h4 fw-bold">Set your location</h2><div class="row g-3"><div class="col-md-6"><label class="form-label">State</label><select name="state_id" class="form-select" required><option value="">Select state</option>@foreach($states as $state)<option value="{{ $state->id }}" @selected((int) old('state_id', $data['state_id'] ?? 0) === $state->id)>{{ $state->name }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">City</label><select name="city_id" class="form-select" required><option value="">Select city</option>@foreach($cities as $city)<option value="{{ $city->id }}" @selected((int) old('city_id', $data['city_id'] ?? 0) === $city->id)>{{ $city->name }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Locality ID <span class="text-muted">(optional)</span></label><input type="number" name="locality_id" class="form-control" value="{{ old('locality_id', $data['locality_id'] ?? '') }}"></div><div class="col-md-6"><label class="form-label">Pincode</label><input name="pincode" class="form-control" maxlength="6" value="{{ old('pincode', $data['pincode'] ?? '') }}" required></div><div class="col-12"><label class="form-label">Full address</label><input name="address_line_1" class="form-control" value="{{ old('address_line_1', $data['address_line_1'] ?? '') }}" required></div><div class="col-12"><label class="form-label">Address line 2 <span class="text-muted">(optional)</span></label><input name="address_line_2" class="form-control" value="{{ old('address_line_2', $data['address_line_2'] ?? '') }}"></div><div class="col-md-6"><label class="form-label">Landmark <span class="text-muted">(optional)</span></label><input name="landmark" class="form-control" value="{{ old('landmark', $data['landmark'] ?? '') }}"></div></div>
            @elseif($step === 5)
                <h2 class="h4 fw-bold">Add contact details</h2><div class="row g-3"><div class="col-md-6"><label class="form-label">Business phone</label><input name="primary_phone" class="form-control" value="{{ old('primary_phone', $data['primary_phone'] ?? '') }}" required></div><div class="col-md-6"><label class="form-label">WhatsApp number</label><input name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $data['whatsapp_number'] ?? '') }}"></div><div class="col-md-6"><label class="form-label">Business email</label><input type="email" name="email" class="form-control" value="{{ old('email', $data['email'] ?? '') }}"></div><div class="col-md-6"><label class="form-label">Website</label><input type="url" name="website_url" class="form-control" placeholder="https://" value="{{ old('website_url', $data['website_url'] ?? '') }}"></div><div class="col-12"><label class="form-label">Business hours <span class="text-muted">(optional JSON)</span></label><textarea name="business_hours_json" class="form-control" rows="3" placeholder='{"monday":"09:00-18:00"}'>{{ old('business_hours_json') }}</textarea></div></div>
            @else
                <h2 class="h4 fw-bold">Choose your membership</h2><div class="row g-3">@foreach($plans as $plan)<div class="col-md-6"><label class="card h-100 p-4 {{ old('plan_code', $data['plan_code'] ?? '') === $plan->code ? 'border-primary shadow-sm' : '' }}"><input type="radio" class="form-check-input mb-3" name="plan_code" value="{{ $plan->code }}" @checked(old('plan_code', $data['plan_code'] ?? ($plan->is_default ? $plan->code : '')) === $plan->code) required><span class="h5 fw-bold">{{ $plan->name }}</span><span class="display-6 fw-bold text-primary">{{ $plan->formattedPrice() }}</span><span class="text-muted">{{ $plan->description }}</span></label></div>@endforeach</div><div class="mt-4 p-3 rounded bg-light"><label class="form-label">Premium custom slug <span class="text-muted">(optional)</span></label><input name="microsite_slug" class="form-control" value="{{ old('microsite_slug', $data['microsite_slug'] ?? '') }}"><div class="form-text">Premium features unlock only after payment is successfully verified.</div></div>
            @endif
            </div><div class="card-footer bg-white border-0 p-4 d-flex justify-content-between"><a href="{{ $step > 1 ? route('business.onboarding.step', [$onboarding, $step - 1]) : route('business.dashboard') }}" class="btn btn-outline-secondary">Back</a><button class="btn btn-primary px-4">{{ $step === 6 ? 'Continue to review' : 'Save & continue' }} <span aria-hidden="true">→</span></button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    @if ($step === 3)
        <style>
            .onboarding-categories .select2-container { width: 100% !important; }
            .onboarding-categories .select2-container--default .select2-selection--single,
            .onboarding-categories .select2-container--default .select2-selection--multiple {
                min-height: 2.9rem;
                border: 1px solid #adb8cc;
                border-radius: 10px;
                background: #fff;
                color: #17233c;
            }
            .onboarding-categories .select2-container--default .select2-selection--single .select2-selection__rendered {
                padding: .65rem 2.5rem .65rem .8rem;
                color: #17233c;
                line-height: 1.5rem;
            }
            .onboarding-categories .select2-container--default .select2-selection--single .select2-selection__arrow { top: .65rem; right: .55rem; }
            .onboarding-categories .select2-container--default .select2-selection--multiple { padding: .2rem .45rem; }
            .onboarding-categories .select2-container--default .select2-selection--multiple .select2-selection__choice { margin-top: .2rem; }
            .onboarding-categories .select2-container--default.select2-container--focus .select2-selection--single,
            .onboarding-categories .select2-container--default.select2-container--focus .select2-selection--multiple,
            .onboarding-categories .select2-container--default.select2-container--open .select2-selection--single { border-color: #1648c0; box-shadow: 0 0 0 3px rgb(22 72 192 / 16%); }
            .onboarding-categories .select2-dropdown { border-color: #adb8cc; border-radius: 8px; overflow: hidden; z-index: 1060; }
            .onboarding-categories .select2-results__options { max-height: 16rem; overflow-y: auto; overscroll-behavior: contain; }
            .onboarding-categories .select2-search--dropdown { padding: .5rem; }
            .onboarding-categories .select2-search--dropdown .select2-search__field { min-height: 2.5rem; padding: .5rem .7rem; border: 1px solid #adb8cc; border-radius: 6px; }
            .onboarding-categories .select2-results__option { padding: .55rem .75rem; }
            .onboarding-categories .select2-results__option--highlighted[aria-selected] { background: #1648c0; }
            .onboarding-categories .select2-selection__choice { max-width: 100%; }
            .onboarding-categories .select2-selection__choice__display { overflow-wrap: anywhere; }
        </style>
        <script>
            jQuery(function ($) {
                $('.onboarding-categories .js-category-select').each(function () {
                    $(this).select2({
                        width: '100%',
                        placeholder: $(this).data('placeholder'),
                        closeOnSelect: !this.multiple
                    });
                });
            });
        </script>
    @endif
@endpush
