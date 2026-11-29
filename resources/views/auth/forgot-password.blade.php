@extends('layouts.guest')
@section('title', 'Forgot password')

@section('content')
    <h1 style="margin:14px 0 6px">Reset your password</h1>
    <p class="muted">Enter your account email and we will send a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-field name="email" label="Email" type="email" required autocomplete="username" autofocus />
        <button type="submit" class="btn btn-block">Send reset link</button>
    </form>
    <div class="guest-links"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
