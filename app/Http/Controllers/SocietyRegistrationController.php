<?php

namespace App\Http\Controllers;

use App\Models\Society;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class SocietyRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.register-society');
    }

    public function store(Request $request, ActivityLogger $activity)
    {
        $data = $request->validate([
            'society_name' => ['required', 'string', 'max:150'],
            'registration_number' => ['nullable', 'string', 'max:60'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'pincode' => ['required', 'digits:6'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'admin_phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], [
            'admin_name' => 'your name',
            'admin_email' => 'email',
            'admin_phone' => 'phone',
        ]);

        $society = DB::transaction(function () use ($data) {
            $society = new Society([
                'name' => $data['society_name'],
                'registration_number' => $data['registration_number'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'contact_email' => strtolower($data['admin_email']),
                'contact_phone' => $data['admin_phone'],
            ]);
            $society->status = Society::STATUS_PENDING;
            $society->save();

            User::create([
                'society_id' => $society->id,
                'name' => $data['admin_name'],
                'email' => strtolower($data['admin_email']),
                'phone' => $data['admin_phone'],
                'password' => $data['password'],
                'role' => User::ROLE_ADMIN,
                'status' => 'pending',
            ]);

            return $society;
        });

        $activity->log('society.registered', 'Society "'.$society->name.'" registered and is awaiting approval.', $society->id);

        return redirect()->route('login')->with(
            'status',
            'Thank you. "'.$society->name.'" has been submitted for approval. You can sign in once the platform administrator approves it.'
        );
    }
}
