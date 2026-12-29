@extends('layouts.app')

@section('content')
<div class="s-auth">
    <div class="s-auth-form">
        @yield('form')
    </div>
    <div class="s-auth-visual" aria-hidden="true">
        <img src="{{ asset('images/site/auth.webp') }}" alt="" width="800" height="1040">
    </div>
</div>
@endsection
