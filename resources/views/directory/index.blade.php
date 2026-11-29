@extends('layouts.app')
@section('title', 'Directory')

@php $isSuper = auth()->user()->isSuperAdmin(); @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Directory</h1>
            <p>Society team, residents and flats.</p>
        </div>
        <div class="actions">
            @if ($canAddTeam)
                <button type="button" class="btn" data-modal-open="member-modal">{{ $isSuper ? 'Add society admin' : 'Add a team member' }}</button>
            @endif
            @if ($canManageResidents)
                <button type="button" class="btn" data-modal-open="resident-modal">Add resident manually</button>
                <button type="button" class="btn btn-ghost" data-modal-open="import-modal">Import residents (CSV)</button>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('directory.index') }}" class="filters" role="search">
        <div class="field">
            <label for="directory-search">Search people</label>
            <input id="directory-search" type="search" name="q" value="{{ $search }}" placeholder="Name, email or phone">
        </div>
        <button type="submit" class="btn">Search</button>
        @if ($search !== '')<a class="btn btn-ghost" href="{{ route('directory.index') }}">Clear</a>@endif
    </form>

    <div class="card">
        <div class="card-head"><h2>Society team</h2><span class="muted small">{{ indian_number($team->count()) }} member(s)</span></div>
        @if ($team->isEmpty())
            <p class="empty">No team members match.</p>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Name</th>
                        <th scope="col">Role</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($team as $member)
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td><strong>{{ $member->name }}</strong></td>
                            <td>{{ $member->roleLabel() }}</td>
                            <td>{{ $member->email }}</td>
                            <td>{{ $member->phone }}</td>
                            <td><span class="badge badge-{{ $member->status }}">{{ ucfirst($member->status) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h2>Residents</h2><span class="muted small">{{ indian_number($residents->count()) }} resident(s)</span></div>
        @if ($residents->isEmpty())
            <p class="empty">{{ $search !== '' ? 'No residents match.' : 'No residents yet.' }}</p>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Name</th>
                        <th scope="col">Flat</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        @if ($canManageResidents)<th scope="col">History</th>@endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($residents as $resident)
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td><strong>{{ $resident->name }}</strong></td>
                            <td>{{ $resident->flats->map->label()->implode(', ') ?: '—' }}</td>
                            <td>{{ $resident->email }}</td>
                            <td>{{ $resident->phone }}</td>
                            @if ($canManageResidents)
                                <td class="nowrap">
                                    <a href="{{ route('billing.index', ['resident' => $resident->id]) }}">Payments</a> ·
                                    <a href="{{ route('complaints.index', ['resident' => $resident->id]) }}">Complaints</a>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h2>Flats</h2><span class="muted small">{{ indian_number($flats->count()) }} flat(s)</span></div>
        @if ($flats->isEmpty())
            <p class="empty">No flats yet. Flats are created when a resident is added.</p>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th scope="col">Sr No</th>
                        <th scope="col">Flat</th>
                        <th scope="col">Floor</th>
                        <th scope="col">Area (sq ft)</th>
                        <th scope="col">Owner</th>
                        <th scope="col">Occupancy</th>
                        @if ($showTenants)<th scope="col">Tenant</th>@endif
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
                            <td>{{ $flat->owner?->name ?? 'Unassigned' }}</td>
                            <td>{{ $flat->occupancyLabel() }}</td>
                            @if ($showTenants)<td>{{ $flat->tenant?->name ?? '—' }}</td>@endif
                            <td>{{ $flat->parking_slot ?: '—' }}</td>
                            <td class="num">{{ inr($flat->maintenance_amount) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

@push('modals')
    @if ($canAddTeam)
        <div class="modal" id="member-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="member-modal-title">
                <div class="modal-head">
                    <h2 id="member-modal-title">{{ $isSuper ? 'Add society admin' : 'Add a team member' }}</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('members.store') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_modal" value="member-modal">
                    <div class="step-tabs" role="tablist">
                        <button type="button" class="step-tab" data-step-tab role="tab">1 · Contact details</button>
                        <button type="button" class="step-tab" data-step-tab role="tab">2 · Role &amp; access</button>
                    </div>
                    <div class="modal-body">
                        <section class="step" data-step>
                            <x-field scope="member-modal" name="name" label="Full name" required autocomplete="off" />
                            <x-field scope="member-modal" name="email" label="Email" type="email" required autocomplete="off" help="They will sign in with this email." />
                            <x-field scope="member-modal" name="phone" label="Phone" type="tel" required autocomplete="off" />
                        </section>
                        <section class="step" data-step>
                            @if ($isSuper)
                                <input type="hidden" name="role" value="admin">
                                <p class="alert alert-info">This creates an <strong>Admin</strong> account for this society. Residents and tenants are managed by the society's own team.</p>
                            @else
                                <x-select scope="member-modal" name="role" label="Role" required placeholder="Choose a role"
                                          :options="['admin' => 'Admin', 'secretary' => 'Secretary', 'chairman' => 'Chairman', 'staff' => 'Staff']"
                                          help="Admin, Secretary and Chairman have full society administration. Staff can publish notices and update complaints only." />
                            @endif
                            <x-field scope="member-modal" name="password" label="Temporary password" type="password" required minlength="8" autocomplete="new-password" help="At least 8 characters. Share it securely and ask them to change it." />
                        </section>
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-step-back>Back</button>
                        <button type="button" class="btn" data-step-next>Next</button>
                        <button type="submit" class="btn" data-step-submit>Create account</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($canManageResidents)
        <div class="modal" id="resident-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="resident-modal-title">
                <div class="modal-head">
                    <h2 id="resident-modal-title">Add resident manually</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('residents.store') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_modal" value="resident-modal">
                    <div class="step-tabs" role="tablist">
                        <button type="button" class="step-tab" data-step-tab role="tab">1 · Account</button>
                        <button type="button" class="step-tab" data-step-tab role="tab">2 · Flat details</button>
                    </div>
                    <div class="modal-body">
                        <section class="step" data-step>
                            <x-field scope="resident-modal" name="name" label="Resident name" required autocomplete="off" />
                            <x-field scope="resident-modal" name="email" label="Email" type="email" required autocomplete="off" help="The resident signs in with this email." />
                            <x-field scope="resident-modal" name="phone" label="Phone" type="tel" required autocomplete="off" />
                            <x-field scope="resident-modal" name="password" label="Initial password" type="password" required minlength="8" autocomplete="new-password" help="At least 8 characters." />
                        </section>
                        <section class="step" data-step>
                            <div class="form-row">
                                <x-field scope="resident-modal" name="wing" label="Wing" required maxlength="10" />
                                <x-field scope="resident-modal" name="flat_number" label="Flat number" required maxlength="20" />
                                <x-field scope="resident-modal" name="floor" label="Floor" type="number" required step="1" />
                            </div>
                            <div class="form-row">
                                <x-field scope="resident-modal" name="area_sqft" label="Area (sq ft)" type="number" min="0" step="0.01" />
                                <x-select scope="resident-modal" name="occupancy" label="Occupancy" required :options="\App\Models\Flat::OCCUPANCIES" value="owner_occupied" />
                            </div>
                            <div class="form-row">
                                <x-field scope="resident-modal" name="parking_slot" label="Parking slot" maxlength="30" help="Optional." />
                                <x-field scope="resident-modal" name="maintenance_amount" label="Monthly maintenance (₹)" type="number" required min="0" step="0.01" />
                            </div>
                        </section>
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-step-back>Back</button>
                        <button type="button" class="btn" data-step-next>Next</button>
                        <button type="submit" class="btn" data-step-submit>Create resident</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal" id="import-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="import-modal-title">
                <div class="modal-head">
                    <h2 id="import-modal-title">Import residents from CSV</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('residents.import') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_modal" value="import-modal">
                    <div class="modal-body">
                        <p>Up to 500 rows per file. The whole file is checked first; one invalid row rejects the import, so nothing is half-saved.</p>
                        <p>
                            <a href="{{ route('residents.template', 'blank') }}">Download blank template</a> ·
                            <a href="{{ route('residents.template', 'sample') }}">Download sample</a>
                        </p>
                        <p class="help">Replace all sample data, including the passwords, and save the spreadsheet as CSV. Occupancy must be owner_occupied, rented or vacant.</p>
                        <x-field scope="import-modal" name="file" label="CSV file" type="file" required accept=".csv,text/csv" />
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Validate and import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
