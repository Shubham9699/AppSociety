<?php

namespace App\Http\Middleware;

use App\Services\SocietyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires an active society workspace for the request.
 *
 * Society users must belong to an active society; the Super Admin must have opened one.
 */
class EnsureSocietyContext
{
    public function __construct(protected SocietyContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $society = $this->context->society();

        if ($user->isSuperAdmin()) {
            if (! $society || ! $society->isActive()) {
                $request->session()->forget(SocietyContext::SESSION_KEY);

                return redirect()->route('dashboard')
                    ->with('error', 'Open an active society workspace first.');
            }

            return $next($request);
        }

        if (! $society || ! $society->isActive() || $user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your society workspace is not active. Please contact your society office.']);
        }

        return $next($request);
    }
}
