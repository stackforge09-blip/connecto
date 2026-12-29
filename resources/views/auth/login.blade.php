@extends('layouts.auth')

@section('title', 'Sign In - HelpConnect')

@section('form')
    <h1 class="s-auth-title">Welcome back</h1>
    <p class="s-auth-lead">Sign in to your HelpConnect account.</p>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label mb-1">Password</label>
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4 form-check">
            <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="s-btn s-btn-wide">Sign In
        </button>
    </form>

        <p class="s-auth-alt">
        New to HelpConnect? <a href="{{ route('register') }}">Create an account</a>
    </p>
@endsection
