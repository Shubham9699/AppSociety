@extends('layouts.app')
@section('title', 'Activity')

@section('content')
    <div class="page-head">
        <div>
            <h1>Activity history</h1>
            <p>Sign-ins, approvals, workspace switching and selected data changes. Passwords and private file paths are never recorded.</p>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('activity.index') }}" class="filters">
            @if ($isSuperAdmin)
                <div class="field">
                    <label for="filter-society">Society</label>
                    <select id="filter-society" name="society">
                        <option value="">All societies</option>
                        @foreach ($societies as $society)
                            <option value="{{ $society->id }}" @selected(($filters['society'] ?? '') == $society->id)>{{ $society->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="field">
                <label for="filter-action">Event type</label>
                <select id="filter-action" name="action">
                    <option value="">All events</option>
                    @foreach (['login' => 'Sign-ins', 'society' => 'Society approval', 'workspace' => 'Workspace switching', 'member' => 'Team accounts', 'resident' => 'Residents', 'bills' => 'Billing', 'payment' => 'Payment review', 'notice' => 'Notices', 'complaint' => 'Complaints', 'tenant' => 'Tenants'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['action'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Filter</button>
            <a class="btn btn-ghost" href="{{ route('activity.index') }}">Clear</a>
        </form>

        @include('activity._table', ['logs' => $logs, 'showSociety' => $isSuperAdmin, 'offset' => ($logs->firstItem() ?? 1) - 1])
        {{ $logs->links('partials.pagination') }}
    </div>
@endsection
