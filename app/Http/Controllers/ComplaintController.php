<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Flat;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SocietyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ComplaintController extends Controller
{
    public function __construct(protected SocietyContext $context, protected ActivityLogger $activity) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $isResident = $user->isResident();
        $canFilterByResident = $user->isManager();

        $query = Complaint::with(['resident', 'flat', 'assignee', 'logs.user'])->latest('id');

        $resident = null;
        $residents = collect();

        if ($isResident) {
            $query->where('user_id', $user->id);
        } elseif ($canFilterByResident) {
            $residents = User::inSociety($this->context->id())->where('role', User::ROLE_RESIDENT)->orderBy('name')->get();

            if ($request->filled('resident')) {
                $resident = $residents->firstWhere('id', (int) $request->query('resident'));
                abort_unless($resident, 404);
                $query->where('user_id', $resident->id);
            }
        }

        if (isset(Complaint::STATUSES[(string) $request->query('status')])) {
            $query->where('status', $request->query('status'));
        }

        return view('complaints.index', [
            'complaints' => $query->paginate(15)->withQueryString(),
            'isResident' => $isResident,
            'canUpdate' => ! $isResident,
            'canFilterByResident' => $canFilterByResident,
            'residents' => $residents,
            'resident' => $resident,
            'filters' => $request->only('resident', 'status'),
            'myFlats' => $isResident ? Flat::where('owner_id', $user->id)->orderBy('wing')->orderBy('flat_number')->get() : collect(),
            'assignees' => $isResident ? collect() : User::inSociety($this->context->id())->whereIn('role', User::TEAM_ROLES)->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Complaint::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(Complaint::PRIORITIES))],
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'flat_id' => ['nullable', 'integer'],
        ]);

        $flatId = null;
        if (! empty($data['flat_id'])) {
            $flatId = Flat::where('owner_id', $user->id)->whereKey($data['flat_id'])->value('id');
            if (! $flatId) {
                throw ValidationException::withMessages(['flat_id' => 'Choose one of your own flats.']);
            }
        }

        $complaint = DB::transaction(function () use ($data, $user, $flatId) {
            $complaint = Complaint::create([
                'user_id' => $user->id,
                'flat_id' => $flatId,
                'category' => $data['category'],
                'priority' => $data['priority'],
                'subject' => $data['subject'],
                'description' => $data['description'],
                'status' => 'submitted',
            ]);

            $complaint->logs()->create(['user_id' => $user->id, 'status' => 'submitted', 'note' => 'Request submitted.']);

            return $complaint;
        });

        $this->activity->log('complaint.submitted', 'Maintenance request "'.$complaint->subject.'" was submitted.', null, ['complaint_id' => $complaint->id]);

        return redirect()->route('complaints.index')->with('status', 'Your request has been submitted.');
    }

    public function update(Request $request, Complaint $complaint)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Complaint::STATUSES))],
            'note' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['nullable', 'integer'],
        ]);

        $assigneeId = $complaint->assigned_to;
        if ($request->has('assigned_to')) {
            $assigneeId = null;
            if (! empty($data['assigned_to'])) {
                $assigneeId = User::inSociety($this->context->id())->whereIn('role', User::TEAM_ROLES)
                    ->whereKey($data['assigned_to'])->value('id');
                if (! $assigneeId) {
                    throw ValidationException::withMessages(['assigned_to' => 'Choose a team member from this society.']);
                }
            }
        }

        $statusChanged = $complaint->status !== $data['status'];
        $note = isset($data['note']) ? trim($data['note']) : '';

        if (! $statusChanged && $note === '' && (int) $assigneeId === (int) $complaint->assigned_to) {
            throw ValidationException::withMessages(['note' => 'Change the status, the assignee, or add a note.']);
        }

        DB::transaction(function () use ($complaint, $data, $note, $assigneeId, $request) {
            $complaint->status = $data['status'];
            $complaint->assigned_to = $assigneeId;

            if (in_array($data['status'], ['resolved', 'closed'], true)) {
                $complaint->resolved_at ??= now();
                if ($note !== '') {
                    $complaint->resolution = $note;
                }
            } else {
                $complaint->resolved_at = null;
            }

            $complaint->save();

            $complaint->logs()->create([
                'user_id' => $request->user()->id,
                'status' => $data['status'],
                'note' => $note !== '' ? $note : null,
            ]);
        });

        $this->activity->log('complaint.updated', 'Request "'.$complaint->subject.'" is now '.$complaint->statusLabel().'.', null, [
            'complaint_id' => $complaint->id,
            'status' => $complaint->status,
        ]);

        return back()->with('status', 'Request updated.');
    }
}
