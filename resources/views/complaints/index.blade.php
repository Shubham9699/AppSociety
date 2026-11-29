@extends('layouts.app')
@section('title', $isResident ? 'My requests' : 'Complaints')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $isResident ? 'My maintenance requests' : 'Complaints' }}</h1>
            <p>
                @if ($resident)
                    Showing requests from <strong>{{ $resident->name }}</strong>.
                    <a href="{{ route('complaints.index') }}">Show the whole society</a>
                @else
                    Statuses move from Submitted → In progress → Resolved → Closed, with a note at each step.
                @endif
            </p>
        </div>
        @if ($isResident)
            <div class="actions"><button type="button" class="btn" data-modal-open="complaint-modal">Raise a request</button></div>
        @endif
    </div>

    <form method="GET" action="{{ route('complaints.index') }}" class="filters">
        @if ($canFilterByResident)
            <div class="field">
                <label for="filter-resident">Resident</label>
                <select id="filter-resident" name="resident">
                    <option value="">All residents</option>
                    @foreach ($residents as $option)
                        <option value="{{ $option->id }}" @selected(($filters['resident'] ?? '') == $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="field">
            <label for="filter-status">Status</label>
            <select id="filter-status" name="status">
                <option value="">All statuses</option>
                @foreach (\App\Models\Complaint::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Filter</button>
        <a class="btn btn-ghost" href="{{ route('complaints.index') }}">Clear</a>
    </form>

    @forelse ($complaints as $complaint)
        @php $scope = 'complaint-'.$complaint->id; @endphp
        <article class="item" id="{{ $scope }}">
            <div class="item-head">
                <h2>{{ $complaint->subject }}</h2>
                <div class="actions">
                    <span class="badge badge-{{ $complaint->priority }}">{{ \App\Models\Complaint::PRIORITIES[$complaint->priority] ?? $complaint->priority }} priority</span>
                    <span class="badge badge-{{ $complaint->status }}">{{ $complaint->statusLabel() }}</span>
                </div>
            </div>
            <div class="item-meta">
                <span>{{ \App\Models\Complaint::CATEGORIES[$complaint->category] ?? $complaint->category }}</span>
                @unless ($isResident)<span>{{ $complaint->resident?->name }}</span>@endunless
                @if ($complaint->flat)<span>Flat {{ $complaint->flat->label() }}</span>@endif
                <span>Raised {{ $complaint->created_at->format('d M Y, h:i A') }}</span>
                @if ($complaint->assignee)<span>Assigned to {{ $complaint->assignee->name }}</span>@endif
            </div>
            <div class="prewrap">{{ $complaint->description }}</div>

            <details style="margin-top:10px" @if ($isResident || old('_modal') === $scope) open @endif>
                <summary>Status history ({{ $complaint->logs->count() }})</summary>
                <ol class="timeline">
                    @foreach ($complaint->logs as $log)
                        <li>
                            <strong>{{ \App\Models\Complaint::STATUSES[$log->status] ?? $log->status }}</strong>
                            <span class="muted small">· {{ $log->created_at->format('d M Y, h:i A') }}@if ($log->user) · {{ $log->user->name }}@endif</span>
                            @if ($log->note)<div class="prewrap">{{ $log->note }}</div>@endif
                        </li>
                    @endforeach
                </ol>
            </details>

            @if ($canUpdate)
                <details style="margin-top:10px" @if (old('_modal') === $scope) open @endif>
                    <summary>Update status</summary>
                    <form method="POST" action="{{ route('complaints.update', $complaint) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_modal" value="{{ $scope }}">
                        <div class="form-row">
                            <x-select :scope="$scope" name="status" label="Status" required :options="\App\Models\Complaint::STATUSES" :value="$complaint->status" />
                            <x-select :scope="$scope" name="assigned_to" label="Assigned to" placeholder="Unassigned"
                                      :options="$assignees->mapWithKeys(fn ($a) => [$a->id => $a->name.' ('.$a->roleLabel().')'])->all()" :value="$complaint->assigned_to" />
                        </div>
                        <x-field :scope="$scope" name="note" label="Note" type="textarea" maxlength="2000" help="Visible to the resident in the status history." />
                        <button type="submit" class="btn">Save update</button>
                    </form>
                </details>
            @endif
        </article>
    @empty
        <div class="card"><p class="empty">{{ $isResident ? 'You have not raised any requests yet.' : 'No complaints match.' }}</p></div>
    @endforelse

    {{ $complaints->links('partials.pagination') }}
@endsection

@push('modals')
    @if ($isResident)
        <div class="modal" id="complaint-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="complaint-modal-title">
                <div class="modal-head">
                    <h2 id="complaint-modal-title">Raise a maintenance request</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('complaints.store') }}">
                    @csrf
                    <input type="hidden" name="_modal" value="complaint-modal">
                    <div class="modal-body">
                        <div class="form-row">
                            <x-select scope="complaint-modal" name="category" label="Category" required placeholder="Choose a category" :options="\App\Models\Complaint::CATEGORIES" />
                            <x-select scope="complaint-modal" name="priority" label="Priority" required :options="\App\Models\Complaint::PRIORITIES" value="medium" />
                        </div>
                        @if ($myFlats->isNotEmpty())
                            <x-select scope="complaint-modal" name="flat_id" label="Flat" placeholder="Common area / not flat-specific"
                                      :options="$myFlats->mapWithKeys(fn ($f) => [$f->id => $f->label()])->all()" :value="$myFlats->count() === 1 ? $myFlats->first()->id : null" />
                        @endif
                        <x-field scope="complaint-modal" name="subject" label="Subject" required maxlength="160" />
                        <x-field scope="complaint-modal" name="description" label="Description" type="textarea" required maxlength="5000" help="What is wrong, where, and since when." />
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Submit request</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
