@extends('layouts.auth')

@section('title', 'Forgot Password - HelpConnect')

@section('form')
    <h1 class="s-auth-title">Reset your password</h1>
    <p class="s-auth-lead">Enter your registered email address and we will send a password reset link.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="s-btn s-btn-wide">Send Reset Link
        </button>
    </form>

        <p class="s-auth-alt">
        Remembered your password? <a href="{{ route('login') }}">Back to sign in</a>
    </p>
@endsection
