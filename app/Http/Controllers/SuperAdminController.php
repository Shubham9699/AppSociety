<?php

namespace App\Http\Controllers;

use App\Models\Society;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SocietyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    public function __construct(protected ActivityLogger $activity) {}

    public function updateStatus(Request $request, Society $society)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Society::STATUS_ACTIVE, Society::STATUS_SUSPENDED])],
        ]);

        $previous = $society->status;

        if ($previous === $data['status']) {
            return back()->with('status', $society->name.' is already '.$previous.'.');
        }

        DB::transaction(function () use ($society, $data, $request, $previous) {
            $society->status = $data['status'];

            if ($data['status'] === Society::STATUS_ACTIVE && $previous === Society::STATUS_PENDING) {
                $society->approved_by = $request->user()->id;
                $society->approved_at = now();

                // The first Admin was created pending together with the society.
                User::where('society_id', $society->id)->where('status', 'pending')->update(['status' => 'active']);
            }

            $society->save();
        });

        if ($data['status'] === Society::STATUS_SUSPENDED
            && (int) $request->session()->get(SocietyContext::SESSION_KEY) === $society->id) {
            $request->session()->forget(SocietyContext::SESSION_KEY);
        }

        [$action, $verb] = match (true) {
            $data['status'] === Society::STATUS_SUSPENDED => ['society.suspended', 'suspended'],
            $previous === Society::STATUS_PENDING => ['society.approved', 'approved'],
            default => ['society.reactivated', 'reactivated'],
        };

        $this->activity->log($action, 'Society "'.$society->name.'" was '.$verb.'.', $society->id);

        return back()->with('status', $society->name.' has been '.$verb.'.');
    }

    public function openWorkspace(Request $request, Society $society)
    {
        if (! $society->isActive()) {
            return back()->with('error', 'Only an active society workspace can be opened.');
        }

        $request->session()->put(SocietyContext::SESSION_KEY, $society->id);
        $this->activity->log('workspace.opened', 'Super Admin opened the "'.$society->name.'" workspace.', $society->id);

        return redirect()->route('dashboard')->with('status', 'You are now working in '.$society->name.'.');
    }

    public function leaveWorkspace(Request $request, SocietyContext $context)
    {
        $society = $context->society();
        $request->session()->forget(SocietyContext::SESSION_KEY);

        if ($society) {
            $this->activity->log('workspace.left', 'Super Admin left the "'.$society->name.'" workspace.', $society->id);
        }

        return redirect()->route('dashboard')->with('status', 'You have left the society workspace.');
    }
}
