@extends('layouts.app')

@section('title', 'Site settings')

@section('content')
<div class="container py-4 d-settings">
    <div class="d-head">
        <div>
            <h1>Site settings</h1>
            <p>Manage HelpConnect branding and public contact details.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="card">
        @csrf
        @method('PATCH')
        <div class="card-body d-grid gap-4">
            <section aria-labelledby="site-branding-title">
                <h2 id="site-branding-title" class="h5 mb-3">Branding</h2>
                <div class="row g-3 align-items-start">
                    <div class="col-lg-7">
                        <label for="site-name" class="form-label">Site name</label>
                        <input id="site-name" name="name" class="form-control" value="{{ old('name', $settings['name']) }}" maxlength="80" required>
                        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="mt-3">
                            <label for="site-tagline" class="form-label">Tagline</label>
                            <input id="site-tagline" name="tagline" class="form-control" value="{{ old('tagline', $settings['tagline']) }}" maxlength="180" required>
                            @error('tagline')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <label for="site-logo" class="form-label">Site logo</label>
                        @if ($settings['logo_path'])
                            <div class="d-settings-logo-preview mb-2"><img src="{{ Storage::url($settings['logo_path']) }}" alt="Current site logo"></div>
                        @else
                            <p class="form-text">No custom logo uploaded. The default HelpConnect mark is shown.</p>
                        @endif
                        <input id="site-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control">
                        <div class="form-text">PNG, JPG, or WebP; maximum 2 MB.</div>
                        @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @if ($settings['logo_path'])
                            <div class="form-check mt-2">
                                <input id="remove-logo" class="form-check-input" type="checkbox" name="remove_logo" value="1">
                                <label class="form-check-label" for="remove-logo">Remove current logo</label>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <section aria-labelledby="site-contact-title">
                <h2 id="site-contact-title" class="h5 mb-3">Public support contact</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="support-email" class="form-label">Support email</label>
                        <input id="support-email" type="email" name="support_email" class="form-control" value="{{ old('support_email', $settings['support_email']) }}">
                        @error('support_email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="support-phone" class="form-label">Support phone</label>
                        <input id="support-phone" type="tel" name="support_phone" class="form-control" value="{{ old('support_phone', $settings['support_phone']) }}">
                        @error('support_phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Save settings</button>
        </div>
    </form>
</div>
@endsection
