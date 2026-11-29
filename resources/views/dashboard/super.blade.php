@extends('layouts.app')
@section('title', 'Societies')

@section('content')
    <div class="page-head">
        <div>
            <h1>Platform overview</h1>
            <p>Approve or suspend societies, and open an active workspace to help its team.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('activity.index') }}">View activity log</a>
    </div>

    <div class="tiles">
        <div class="tile warn"><div class="label">Awaiting approval</div><div class="value">{{ indian_number($counts['pending']) }}</div></div>
        <div class="tile ok"><div class="label">Active societies</div><div class="value">{{ indian_number($counts['active']) }}</div></div>
        <div class="tile"><div class="label">Suspended</div><div class="value">{{ indian_number($counts['suspended']) }}</div></div>
        <div class="tile"><div class="label">Society accounts</div><div class="value">{{ indian_number($counts['users']) }}</div></div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Societies</h2></div>
        @if ($societies->isEmpty())
            <p class="empty">No societies have registered yet.</p>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Society</th>
                        <th scope="col">Location</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Accounts</th>
                        <th scope="col">Status</th>
                        <th scope="col">Registered</th>
                        <th scope="col">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($societies as $society)
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td>
                                <strong>{{ $society->name }}</strong>
                                @if ($society->registration_number)<div class="muted small">{{ $society->registration_number }}</div>@endif
                            </td>
                            <td>{{ $society->city }}, {{ $society->state }}</td>
                            <td>
                                {{ $society->contact_email }}
                                <div class="muted small">{{ $society->contact_phone }}</div>
                            </td>
                            <td class="num">{{ indian_number($society->users_count) }}</td>
                            <td><span class="badge badge-{{ $society->status }}">{{ ucfirst($society->status) }}</span></td>
                            <td class="nowrap">{{ $society->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="actions">
                                    @if ($society->status === 'active')
                                        <form method="POST" action="{{ route('super.workspace.open', $society) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-sm">Open workspace</button>
                                        </form>
                                        <form method="POST" action="{{ route('super.societies.status', $society) }}" class="inline-form"
                                              data-confirm="Suspend {{ $society->name }}? Its members will not be able to sign in.">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="suspended">
                                            <button type="submit" class="btn btn-ghost btn-sm">Suspend</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('super.societies.status', $society) }}" class="inline-form">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn btn-sm">{{ $society->status === 'pending' ? 'Approve' : 'Reactivate' }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="help">To add a society Admin, open the society's workspace and use <strong>Add society admin</strong> in its Directory.</p>
        @endif
    </div>

    <div class="card">
        <div class="card-head">
            <h2>Recent activity</h2>
            <a href="{{ route('activity.index') }}">See all</a>
        </div>
        @include('activity._table', ['logs' => $activity, 'showSociety' => true, 'offset' => 0])
    </div>
@endsection
