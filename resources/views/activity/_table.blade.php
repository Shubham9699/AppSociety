@if ($logs->isEmpty())
    <p class="empty">No activity has been recorded yet.</p>
@else
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th scope="col">Sr No</th>
                <th scope="col">When</th>
                @if ($showSociety)<th scope="col">Society</th>@endif
                <th scope="col">Who</th>
                <th scope="col">Event</th>
                <th scope="col">Details</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td class="num">{{ $offset + $loop->iteration }}</td>
                    <td class="nowrap">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                    @if ($showSociety)<td>{{ $log->society?->name ?? 'Platform' }}</td>@endif
                    <td>
                        {{ $log->user?->name ?? 'Not signed in' }}
                        @if ($log->user)<div class="muted small">{{ $log->user->roleLabel() }}</div>@endif
                    </td>
                    <td><span class="badge">{{ $log->action }}</span></td>
                    <td>{{ $log->description }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
