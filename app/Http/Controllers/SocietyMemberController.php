<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SocietyContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SocietyMemberController extends Controller
{
    public function store(Request $request, SocietyContext $context, ActivityLogger $activity)
    {
        $actor = $request->user();

        // The Super Admin's "Add society admin" action can only ever create an Admin.
        $allowedRoles = $actor->isSuperAdmin() ? [User::ROLE_ADMIN] : User::TEAM_ROLES;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', Password::min(8)],
        ]);

        $member = User::create([
            'society_id' => $context->id(),
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => $data['role'],
            'status' => 'active',
        ]);

        $activity->log('member.created', $member->roleLabel().' account created for '.$member->name.'.', null, [
            'member_id' => $member->id,
            'role' => $member->role,
        ]);

        return redirect()->route('directory.index')
            ->with('status', $member->name.' was added as '.$member->roleLabel().'.');
    }
}
