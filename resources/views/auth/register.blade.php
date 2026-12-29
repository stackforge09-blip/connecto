@extends('layouts.auth')

@section('title', 'Register - HelpConnect')

@section('form')
    <h1 class="s-auth-title">Create your HelpConnect Account</h1>
    <p class="s-auth-lead">Join India's local business discovery platform as a visitor or business owner.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Indian Mobile Number</label>
            <div class="input-group">
                <span class="input-group-text">+91</span>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="9876543210" class="form-control @error('phone') is-invalid @enderror" required>
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-text">10-digit Indian mobile starting with 6, 7, 8, or 9.</div>
        </div>

        <div class="mb-3">
            <label for="role" class="form-label">Account Type</label>
            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                <option value="public_visitor" @selected(old('role', 'public_visitor') === 'public_visitor')>Public Visitor (Discover &amp; Inquire)</option>
                <option value="business_owner" @selected(old('role') === 'business_owner')>Business Owner (List &amp; Manage Business)</option>
            </select>
            @error('role')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">Minimum 8 characters with uppercase, lowercase, number, and symbol.</div>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
        </div>

        <button type="submit" class="s-btn s-btn-wide">Create Account
        </button>
    </form>

        <p class="s-auth-alt">
        Already have an account? <a href="{{ route('login') }}">Sign in</a>
    </p>
@endsection
