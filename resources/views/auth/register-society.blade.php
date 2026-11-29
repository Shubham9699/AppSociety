@extends('layouts.guest')
@section('title', 'Register your society')
@section('card-class', 'wide')

@section('content')
    <h1 style="margin:14px 0 6px">Register your society</h1>
    <p class="muted">This creates your society workspace and its first Admin account. Both stay pending until the platform administrator approves them.</p>

    <form method="POST" action="{{ route('society.register.store') }}" novalidate>
        @csrf
        <fieldset>
            <legend>Society</legend>
            <div class="form-row">
                <x-field name="society_name" label="Society name" required />
                <x-field name="registration_number" label="Registration number" help="Optional." />
            </div>
            <x-field name="address" label="Address" required autocomplete="street-address" />
            <div class="form-row">
                <x-field name="city" label="City" required />
                <x-field name="state" label="State" required />
                <x-field name="pincode" label="PIN code" required inputmode="numeric" maxlength="6" />
            </div>
        </fieldset>

        <fieldset>
            <legend>First Admin account</legend>
            <div class="form-row">
                <x-field name="admin_name" label="Your name" required autocomplete="name" />
                <x-field name="admin_phone" label="Phone" type="tel" required autocomplete="tel" />
            </div>
            <x-field name="admin_email" label="Email" type="email" required autocomplete="username" help="You will sign in with this email once approved." />
            <div class="form-row">
                <x-field name="password" label="Password" type="password" required autocomplete="new-password" help="At least 8 characters." />
                <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
            </div>
        </fieldset>

        <button type="submit" class="btn btn-block">Submit for approval</button>
    </form>
    <div class="guest-links"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
