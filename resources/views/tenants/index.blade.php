@extends('layouts.app')
@section('title', $isResident ? 'My tenant' : 'Tenants')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $isResident ? 'Tenant details for my flat' : 'Tenant records' }}</h1>
            <p>Tenants do not have portal accounts. These are contact records kept against a flat; rent agreements are stored privately.</p>
        </div>
    </div>

    @if ($isResident)
        @forelse ($flats as $flat)
            @php $scope = 'tenant-'.$flat->id; $tenant = $flat->tenant; @endphp
            <div class="card">
                <div class="card-head">
                    <h2>Flat {{ $flat->label() }}</h2>
                    <span class="badge">{{ $tenant ? 'Tenant on record' : 'No tenant on record' }}</span>
                </div>

                <form method="POST" action="{{ route('tenants.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_modal" value="{{ $scope }}">
                    <input type="hidden" name="flat_id" value="{{ $flat->id }}">
                    <div class="form-row">
                        <x-field :scope="$scope" name="name" label="Tenant name" required :value="$tenant?->name" />
                        <x-field :scope="$scope" name="phone" label="Phone" type="tel" required :value="$tenant?->phone" />
                        <x-field :scope="$scope" name="email" label="Email" type="email" :value="$tenant?->email" help="Optional." />
                    </div>
                    <div class="form-row">
                        <x-field :scope="$scope" name="lease_start" label="Lease start" type="date" :value="$tenant?->lease_start?->format('Y-m-d')" />
                        <x-field :scope="$scope" name="lease_end" label="Lease end" type="date" :value="$tenant?->lease_end?->format('Y-m-d')" />
                        <x-field :scope="$scope" name="agreement" label="Rent agreement (PDF)" type="file" accept=".pdf,application/pdf"
                                 :help="$tenant?->agreement_path ? 'A new file replaces the stored agreement.' : 'Optional. PDF, up to 10 MB.'" />
                    </div>
                    <div class="actions">
                        <button type="submit" class="btn">{{ $tenant ? 'Save changes' : 'Add tenant' }}</button>
                        @if ($tenant?->agreement_path)
                            <a class="btn btn-ghost" href="{{ route('tenants.agreement', $tenant) }}">Download agreement</a>
                        @endif
                    </div>
                </form>

                @if ($tenant)
                    <form method="POST" action="{{ route('tenants.destroy', $tenant) }}" style="margin-top:10px"
                          data-confirm="Remove the tenant details and stored agreement for flat {{ $flat->label() }}?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Remove tenant</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="card"><p class="empty">No flat is assigned to your account yet. Please contact your society office.</p></div>
        @endforelse
    @else
        <div class="card">
            @if ($tenants->isEmpty())
                <p class="empty">No tenant records yet. Resident owners add them for their own flats.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th scope="col">Sr No</th>
                            <th scope="col">Flat</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Tenant</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Email</th>
                            <th scope="col">Lease</th>
                            <th scope="col">Agreement</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($tenants as $tenant)
                            <tr>
                                <td class="num">{{ $loop->iteration }}</td>
                                <td><strong>{{ $tenant->flat?->label() }}</strong></td>
                                <td>{{ $tenant->flat?->owner?->name ?? '—' }}</td>
                                <td>{{ $tenant->name }}</td>
                                <td>{{ $tenant->phone }}</td>
                                <td>{{ $tenant->email ?: '—' }}</td>
                                <td class="nowrap">
                                    {{ $tenant->lease_start?->format('d M Y') ?? '—' }} to {{ $tenant->lease_end?->format('d M Y') ?? '—' }}
                                </td>
                                <td>
                                    @if ($tenant->agreement_path)
                                        <a href="{{ route('tenants.agreement', $tenant) }}">Download</a>
                                    @else
                                        <span class="muted">Not uploaded</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
