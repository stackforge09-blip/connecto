@extends('layouts.app')

@section('title', 'Forgot Password - HelpConnect')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-7 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-1">Reset your password</h1>
                    <p class="text-muted small mb-4">Enter your registered email address and we will send a password reset link.</p>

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
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-envelope me-1"></i> Send Reset Link
                        </button>
                    </form>

                    <hr class="my-4">
                    <p class="text-center small text-muted mb-0">
                        Remembered your password? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Back to sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
