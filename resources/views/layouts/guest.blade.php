<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · SocityApp</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="guest">
    <div class="guest-card @yield('card-class')">
        <div class="guest-brand"><span class="brand-mark" aria-hidden="true">🏢</span> SocityApp</div>
        <p class="muted">Society management, organized in one place</p>
        @include('partials.flash')
        @yield('content')
    </div>
</main>
</body>
</html>
