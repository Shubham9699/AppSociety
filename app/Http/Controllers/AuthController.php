<?php

namespace App\Http\Controllers;

use App\Models\Society;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SocietyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected const MAX_ATTEMPTS = 5;

    protected const DECAY_SECONDS = 60;

    public function __construct(protected ActivityLogger $activity) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower($credentials['email']);
        $throttleKey = 'login:'.$email.'|'.$request->ip();
        $user = User::where('email', $email)->first();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $this->activity->log('login.blocked', 'Sign-in blocked after too many attempts.', $user?->society_id, ['email' => $email], $user?->id);

            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $this->activity->log('login.failed', 'Failed sign-in attempt.', $user?->society_id, ['email' => $email], $user?->id);

            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        if ($reason = $this->blockedReason($user)) {
            $this->activity->log('login.blocked', 'Sign-in blocked: '.$reason, $user->society_id, ['email' => $email], $user->id);

            throw ValidationException::withMessages(['email' => $reason]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget(SocietyContext::SESSION_KEY);

        $this->activity->log('login.success', $user->name.' signed in.', $user->society_id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        if ($user = $request->user()) {
            $this->activity->log('logout', $user->name.' signed out.', $user->society_id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }

    public function registerDisabled()
    {
        return redirect()->route('login')->with(
            'status',
            'Resident sign-up is not open to the public. Please contact your society office for an account.'
        );
    }

    /** Why this otherwise-valid account may not sign in, or null if it may. */
    protected function blockedReason(User $user): ?string
    {
        if ($user->status === 'disabled') {
            return 'This account has been disabled. Please contact your society office.';
        }

        if ($user->isSuperAdmin()) {
            return $user->status === 'active' ? null : 'This account is not active.';
        }

        $society = $user->society;

        if (! $society) {
            return 'This account is not linked to a society.';
        }

        if ($society->status === Society::STATUS_PENDING || $user->status === 'pending') {
            return 'Your society registration is awaiting approval by the platform administrator.';
        }

        if ($society->status === Society::STATUS_SUSPENDED) {
            return 'Your society workspace is suspended. Please contact the platform administrator.';
        }

        return null;
    }
}
