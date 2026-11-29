<?php

namespace App\Http\Controllers;

use App\Models\Flat;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Tenant contact records. Tenants never sign in; a resident owner maintains the record
 * for their own flat, and society managers can review them. The Super Admin has no access.
 */
class TenantController extends Controller
{
    public function __construct(protected ActivityLogger $activity) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isResident()) {
            return view('tenants.index', [
                'isResident' => true,
                'flats' => Flat::with('tenant')->where('owner_id', $user->id)->orderBy('wing')->orderBy('flat_number')->get(),
                'tenants' => collect(),
            ]);
        }

        return view('tenants.index', [
            'isResident' => false,
            'flats' => collect(),
            'tenants' => Tenant::with('flat.owner')->get()->sortBy(fn (Tenant $t) => $t->flat?->label())->values(),
        ]);
    }

    /** Add or update the tenant contact for one of the resident's own flats. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'flat_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'lease_start' => ['nullable', 'date'],
            'lease_end' => ['nullable', 'date', 'after_or_equal:lease_start'],
            'agreement' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], ['agreement.mimes' => 'The rent agreement must be a PDF file.']);

        $flat = Flat::where('owner_id', $request->user()->id)->whereKey($data['flat_id'])->first();
        if (! $flat) {
            throw ValidationException::withMessages(['flat_id' => 'You can only manage the tenant for your own flat.']);
        }

        $tenant = Tenant::firstOrNew(['flat_id' => $flat->id]);
        $isNew = ! $tenant->exists;
        $oldAgreement = $tenant->agreement_path;
        $newAgreement = $request->hasFile('agreement')
            ? $request->file('agreement')->store('tenant-agreements/'.$flat->society_id, 'local')
            : null;

        DB::transaction(function () use ($tenant, $data, $newAgreement, $flat) {
            $tenant->fill([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'lease_start' => $data['lease_start'] ?? null,
                'lease_end' => $data['lease_end'] ?? null,
            ]);

            if ($newAgreement) {
                $tenant->agreement_path = $newAgreement;
            }

            $tenant->save();
            $flat->update(['occupancy' => 'rented']);
        });

        if ($newAgreement && $oldAgreement) {
            Storage::disk('local')->delete($oldAgreement);
        }

        $this->activity->log(
            $isNew ? 'tenant.added' : 'tenant.updated',
            'Tenant contact '.($isNew ? 'added to' : 'updated for').' flat '.$flat->label().'.',
            null,
            ['flat_id' => $flat->id, 'agreement_uploaded' => (bool) $newAgreement]
        );

        return redirect()->route('tenants.index')->with('status', 'Tenant details saved for flat '.$flat->label().'.');
    }

    public function destroy(Request $request, Tenant $tenant)
    {
        $this->authorizeOwner($request->user(), $tenant);

        $flat = $tenant->flat;
        $agreement = $tenant->agreement_path;

        DB::transaction(function () use ($tenant, $flat) {
            $tenant->delete();
            $flat->update(['occupancy' => 'owner_occupied']);
        });

        if ($agreement) {
            Storage::disk('local')->delete($agreement);
        }

        $this->activity->log('tenant.removed', 'Tenant contact removed from flat '.$flat->label().'.', null, ['flat_id' => $flat->id]);

        return redirect()->route('tenants.index')->with('status', 'Tenant details removed from flat '.$flat->label().'.');
    }

    public function agreement(Request $request, Tenant $tenant)
    {
        if (! $request->user()->isManager()) {
            $this->authorizeOwner($request->user(), $tenant);
        }

        abort_unless($tenant->agreement_path && Storage::disk('local')->exists($tenant->agreement_path), 404);

        return Storage::disk('local')->download($tenant->agreement_path, 'rent-agreement-'.$tenant->flat->label().'.pdf');
    }

    protected function authorizeOwner(User $user, Tenant $tenant): void
    {
        abort_unless($tenant->flat && (int) $tenant->flat->owner_id === (int) $user->id, 403);
    }
}
