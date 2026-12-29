@extends('layouts.auth')

@section('title', 'Verify Email - HelpConnect')

@section('form')
    <h1 class="s-auth-title">Verify your email address</h1>
    <p class="s-auth-lead">
        Before accessing your dashboard, please verify <strong>{{ auth()->user()->email }}</strong> by clicking the verification link we emailed to you.
    </p>

    <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="s-btn">Resend Verification Email
            </button>
        </form>
        <a href="{{ route('account.profile') }}" class="s-btn s-btn-line">Update Email in Profile</a>
    </div>
@endsection
