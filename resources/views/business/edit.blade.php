@extends('layouts.app')

@section('title', 'Edit Business - HelpConnect')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Edit: {{ $business->name }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('business.listings.update', $business) }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label fw-medium">Business Name</label>
                            <input type="text" name="name" value="{{ old('name', $business->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Tagline</label>
                            <input type="text" name="tagline" value="{{ old('tagline', $business->tagline) }}" class="form-control">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-medium">Category</label>
                                <select name="primary_category_id" class="form-select" required>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('primary_category_id', $business->primary_category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">State</label>
                                <select name="state_id" class="form-select" required>
                                    @foreach ($states as $state)
                                        <option value="{{ $state->id }}" @selected(old('state_id', $business->state_id) == $state->id)>{{ $state->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-medium">City</label>
                                <select name="city_id" class="form-select" required>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city->id }}" @selected(old('city_id', $business->city_id) == $city->id)>{{ $city->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium">Primary Indian Mobile</label>
                                <input type="tel" name="primary_phone" value="{{ old('primary_phone', $business->primary_phone) }}" class="form-control @error('primary_phone') is-invalid @enderror" required>
                                @error('primary_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium">PIN Code</label>
                                <input type="text" name="pincode" value="{{ old('pincode', $business->pincode) }}" maxlength="6" class="form-control @error('pincode') is-invalid @enderror" required>
                                @error('pincode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Address</label>
                            <input type="text" name="address_line_1" value="{{ old('address_line_1', $business->address_line_1) }}" class="form-control" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">Description</label>
                            <textarea name="description" rows="3" class="form-control">{{ old('description', $business->description) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="{{ route('business.listings.show', $business) }}" class="btn btn-outline-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
