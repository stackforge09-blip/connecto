@extends('layouts.app')

@section('title', 'Too Many Attempts - HelpConnect')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-danger shadow-sm">
                <div class="card-body p-4 text-center">
                    <i class="bi bi-shield-exclamation text-danger display-4 mb-3"></i>
                    <h2 class="h4 fw-bold mb-2">Too Many Requests</h2>
                    <p class="text-muted mb-3">{{ $message ?? 'Too many attempts. Please wait before trying again.' }}</p>
                    <a href="{{ url()->previous() ?: route('login') }}" class="btn btn-primary">
                        <i class="bi bi-arrow-left me-1"></i> Go Back
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
