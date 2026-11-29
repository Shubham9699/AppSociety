@php
    $me = auth()->user();
    $currentSociety = app(\App\Services\SocietyContext::class)->society();
    $inWorkspace = $currentSociety && $currentSociety->isActive();
    $nav = [];
    $nav[] = ['dashboard', 'dashboard', '🏠', $me->isSuperAdmin() && ! $inWorkspace ? 'Societies' : 'Dashboard'];
    if ($inWorkspace) {
        if ($me->isTeam() || $me->isSuperAdmin()) { $nav[] = ['directory.index', 'directory.*', '👥', 'Directory']; }
        if ($me->isManager() || $me->isResident()) { $nav[] = ['billing.index', 'billing.*', '💳', $me->isResident() ? 'My bills' : 'Billing']; }
        $nav[] = ['notices.index', 'notices.*', '📢', 'Notices'];
        $nav[] = ['complaints.index', 'complaints.*', '🔧', $me->isResident() ? 'My requests' : 'Complaints'];
        if ($me->isManager() || $me->isResident()) { $nav[] = ['tenants.index', 'tenants.*', '🏷️', $me->isResident() ? 'My tenant' : 'Tenants']; }
    }
    if ($me->isManager() || $me->isSuperAdmin()) { $nav[] = ['activity.index', 'activity.*', '📜', 'Activity']; }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · SocityApp</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body @if ($errors->any() && old('_modal')) data-open-modal="{{ old('_modal') }}" @endif>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark" aria-hidden="true">🏢</span> SocityApp</a>

        <div class="workspace">
            @if ($inWorkspace)
                <span>Society workspace</span>
                <strong>{{ $currentSociety->name }}</strong>
                <span>{{ $currentSociety->city }}</span>
            @else
                <span>Platform</span>
                <strong>All societies</strong>
            @endif
        </div>

        <nav class="nav" aria-label="Main">
            @foreach ($nav as [$route, $pattern, $icon, $label])
                <a href="{{ route($route) }}" @class(['active' => request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <span class="ico" aria-hidden="true">{{ $icon }}</span> {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="sidebar-foot">
            <strong>{{ $me->name }}</strong>
            {{ $me->roleLabel() }}
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="who">
                <button type="button" class="btn btn-ghost btn-sm menu-toggle" aria-controls="sidebar" aria-expanded="false">☰ Menu</button>
                <span class="muted small">{{ now()->format('l, d M Y') }}</span>
            </div>
            <div class="who">
                <span class="small"><strong>{{ $me->name }}</strong> · {{ $me->roleLabel() }}</span>
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Sign out</button>
                </form>
            </div>
        </header>

        @if ($me->isSuperAdmin() && $inWorkspace)
            <div class="banner" role="status">
                <span>You are working inside <strong>{{ $currentSociety->name }}</strong> as Platform Super Admin.</span>
                <form method="POST" action="{{ route('super.workspace.leave') }}" class="inline-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost btn-sm">Leave workspace</button>
                </form>
            </div>
        @endif

        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

@stack('modals')
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
