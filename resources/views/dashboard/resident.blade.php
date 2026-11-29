@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>Welcome, {{ auth()->user()->name }}</h1>
            <p>Your flat, bills, maintenance requests and society notices.</p>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('billing.index') }}">My bills</a>
            <a class="btn btn-ghost" href="{{ route('complaints.index') }}">Raise a request</a>
        </div>
    </div>

    <div class="tiles">
        <div class="tile {{ $outstanding > 0 ? 'warn' : 'ok' }}"><div class="label">Amount due</div><div class="value">{{ inr($outstanding) }}</div></div>
        <div class="tile"><div class="label">Bills to settle</div><div class="value">{{ indian_number($dueBills->count()) }}</div></div>
        <div class="tile ok"><div class="label">Bills paid</div><div class="value">{{ indian_number($paidCount) }}</div></div>
        <div class="tile"><div class="label">Open requests</div><div class="value">{{ indian_number($openComplaints) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>My flat{{ $flats->count() === 1 ? '' : 's' }}</h2><a href="{{ route('tenants.index') }}">Tenant details</a></div>
        @if ($flats->isEmpty())
            <p class="empty">No flat is assigned to your account yet. Please contact your society office.</p>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Flat</th>
                        <th scope="col">Floor</th>
                        <th scope="col">Area (sq ft)</th>
                        <th scope="col">Occupancy</th>
                        <th scope="col">Parking</th>
                        <th scope="col">Monthly maintenance</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($flats as $flat)
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td><strong>{{ $flat->label() }}</strong></td>
                            <td class="num">{{ $flat->floor }}</td>
                            <td class="num">{{ $flat->area_sqft !== null ? indian_number($flat->area_sqft) : '—' }}</td>
                            <td>{{ $flat->occupancyLabel() }}@if ($flat->tenant) <span class="muted small">({{ $flat->tenant->name }})</span>@endif</td>
                            <td>{{ $flat->parking_slot ?: '—' }}</td>
                            <td class="num">{{ inr($flat->maintenance_amount) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="card-head"><h2>Bills to settle</h2><a href="{{ route('billing.index') }}">All bills</a></div>
            @forelse ($dueBills->take(5) as $bill)
                <div class="item">
                    <div class="item-head">
                        <strong>{{ $bill->billing_month->format('F Y') }} · Flat {{ $bill->flat?->label() }}</strong>
                        <span class="badge badge-{{ $bill->status }}">{{ $bill->statusLabel() }}</span>
                    </div>
                    <div class="item-meta">
                        <span>{{ inr($bill->amount) }}</span>
                        <span>Due {{ $bill->due_date->format('d M Y') }}</span>
                        @if ($bill->isOverdue())<span class="badge badge-overdue">Overdue</span>@endif
                    </div>
                </div>
            @empty
                <p class="empty">You are all settled. No bills are due.</p>
            @endforelse
        </div>

        <div class="card">
            <div class="card-head"><h2>Latest notices</h2><a href="{{ route('notices.index') }}">Notice board</a></div>
            @forelse ($notices as $notice)
                <div class="item">
                    <div class="item-head">
                        <strong>{{ $notice->title }}</strong>
                        @if ($notice->is_pinned)<span class="badge badge-pin">Pinned</span>@endif
                    </div>
                    <div class="item-meta">
                        <span class="badge badge-{{ $notice->priority }}">{{ \App\Models\Notice::PRIORITIES[$notice->priority] ?? $notice->priority }}</span>
                        <span>{{ $notice->published_at?->format('d M Y') }}</span>
                    </div>
                </div>
            @empty
                <p class="empty">No notices yet.</p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>My recent requests</h2><a href="{{ route('complaints.index') }}">All requests</a></div>
        @forelse ($complaints as $complaint)
            <div class="item">
                <div class="item-head">
                    <strong>{{ $complaint->subject }}</strong>
                    <span class="badge badge-{{ $complaint->status }}">{{ $complaint->statusLabel() }}</span>
                </div>
                <div class="item-meta"><span>Raised {{ $complaint->created_at->format('d M Y') }}</span></div>
            </div>
        @empty
            <p class="empty">You have not raised any maintenance requests.</p>
        @endforelse
    </div>
@endsection
