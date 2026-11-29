<?php

namespace App\Http\Controllers;

use App\Models\Flat;
use App\Models\User;
use App\Services\SocietyContext;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    public function index(Request $request, SocietyContext $context)
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $members = User::inSociety($context->id())
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->with('flats')
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'chairman' THEN 1 WHEN 'secretary' THEN 2 WHEN 'staff' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        // Tenant records are off-limits to the Super Admin and to Staff.
        $flats = Flat::with($user->isManager() ? ['owner', 'tenant'] : ['owner'])
            ->orderBy('wing')->orderBy('flat_number')->get();

        return view('directory.index', [
            'team' => $members->where('role', '!=', User::ROLE_RESIDENT)->values(),
            'residents' => $members->where('role', User::ROLE_RESIDENT)->values(),
            'flats' => $flats,
            'search' => $search,
            'canManageResidents' => $user->isManager(),
            'canAddTeam' => $user->isManager() || $user->isSuperAdmin(),
            'showTenants' => $user->isManager(),
        ]);
    }
}
