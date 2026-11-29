@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $society->name }}</h1>
            <p>{{ $society->address }}, {{ $society->city }} {{ $society->pincode }}</p>
        </div>
    </div>

    <div class="tiles">
        @isset($metrics['residents'])
            <div class="tile"><div class="label">Residents</div><div class="value">{{ indian_number($metrics['residents']) }}</div></div>
            <div class="tile"><div class="label">Flats</div><div class="value">{{ indian_number($metrics['flats']) }}</div></div>
        @endisset
        @if ($canSeeMoney)
            <div class="tile warn"><div class="label">Outstanding dues</div><div class="value">{{ inr($metrics['outstanding']) }}</div></div>
            <div class="tile ok"><div class="label">Collected this month</div><div class="value">{{ inr($metrics['collected_month']) }}</div></div>
            <div class="tile"><div class="label">Payments to review</div><div class="value">{{ indian_number($metrics['pending_review']) }}</div></div>
        @endif
        <div class="tile"><div class="label">Open complaints</div><div class="value">{{ indian_number($metrics['open_complaints']) }}</div></div>
        <div class="tile"><div class="label">Notices</div><div class="value">{{ indian_number($metrics['notices']) }}</div></div>
    </div>

    @if ($canSeeMoney && $pendingBills->isNotEmpty())
        <div class="card">
            <div class="card-head">
                <h2>Payments waiting for review</h2>
                <a href="{{ route('billing.index', ['status' => 'pending_review']) }}">Review in Billing</a>
            </div>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Bill</th>
                        <th scope="col">Flat</th>
                        <th scope="col">Resident</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Submitted</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($pendingBills as $bill)
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td>{{ $bill->bill_number }}</td>
                            <td>{{ $bill->flat?->label() }}</td>
                            <td>{{ $bill->flat?->owner?->name ?? '—' }}</td>
                            <td class="num">{{ inr($bill->amount) }}</td>
                            <td class="nowrap">{{ $bill->proof_submitted_at?->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="grid grid-2">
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

        <div class="card">
            <div class="card-head"><h2>Recent complaints</h2><a href="{{ route('complaints.index') }}">All complaints</a></div>
            @forelse ($complaints as $complaint)
                <div class="item">
                    <div class="item-head">
                        <strong>{{ $complaint->subject }}</strong>
                        <span class="badge badge-{{ $complaint->status }}">{{ $complaint->statusLabel() }}</span>
                    </div>
                    <div class="item-meta">
                        <span>{{ $complaint->resident?->name }}</span>
                        @if ($complaint->flat)<span>Flat {{ $complaint->flat->label() }}</span>@endif
                        <span>{{ $complaint->created_at->format('d M Y') }}</span>
                    </div>
                </div>
            @empty
                <p class="empty">No complaints yet.</p>
            @endforelse
        </div>
    </div>
@endsection
