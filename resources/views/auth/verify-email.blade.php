@extends('layouts.app')

@section('title', 'Verify Email - HelpConnect')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5 text-center">
                    <i class="bi bi-envelope-check text-primary display-4 mb-3"></i>
                    <h1 class="h4 fw-bold mb-2">Verify your email address</h1>
                    <p class="text-muted small mb-4">
                        Before accessing your dashboard, please verify <strong>{{ auth()->user()->email }}</strong> by clicking the verification link we emailed to you.
                    </p>

                    <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-arrow-repeat me-1"></i> Resend Verification Email
                            </button>
                        </form>
                        <a href="{{ route('account.profile') }}" class="btn btn-outline-secondary">Update Email in Profile</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
