@extends('layouts.guest')
@section('title', 'Choose a new password')

@section('content')
    <h1 style="margin:14px 0 14px">Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required autocomplete="username" />
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" help="At least 8 characters." />
        <x-field name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
        <button type="submit" class="btn btn-block">Reset password</button>
    </form>
    <div class="guest-links"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
