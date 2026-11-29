<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Society;
use App\Services\SocietyContext;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request, SocietyContext $context)
    {
        $user = $request->user();
        $query = ActivityLog::with(['user', 'society'])->latest('id');
        $societies = collect();

        if ($user->isSuperAdmin()) {
            // Platform-wide review, optionally narrowed to one society.
            $societies = Society::orderBy('name')->get(['id', 'name']);
            if ($request->filled('society')) {
                $query->where('society_id', (int) $request->query('society'));
            }
        } else {
            $societyId = $context->id();
            abort_unless($societyId, 403);
            $query->where('society_id', $societyId);
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', $request->query('action').'%');
        }

        return view('activity.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'societies' => $societies,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'filters' => $request->only('society', 'action'),
        ]);
    }
}
