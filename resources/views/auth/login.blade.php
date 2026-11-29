@extends('layouts.guest')
@section('title', 'Sign in')

@section('content')
    <h1 style="margin:14px 0 14px">Sign in</h1>
    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf
        <x-field name="email" label="Email" type="email" required autocomplete="username" autofocus />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="field">
            <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
        </div>
        <button type="submit" class="btn btn-block">Sign in</button>
    </form>
    <p class="help" style="margin-top:12px">Your permissions are set by your account; there is no role to choose.</p>
    <div class="guest-links">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        <a href="{{ route('society.register') }}">Register your society</a>
    </div>
    <p class="help" style="margin-top:12px">Residents: accounts are created by your society office. Please contact them for access.</p>
@endsection
