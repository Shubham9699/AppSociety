<?php

namespace App\Services;

use App\Models\Society;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves which society workspace the current request is allowed to touch.
 *
 * - Society users (admin, secretary, chairman, staff, resident) are always bound to their own society.
 * - The Super Admin keeps the platform role; the workspace they opened is held in the session.
 * - With no authenticated user (console, seeders, login lookup) no scoping is enforced.
 */
class SocietyContext
{
    public const SESSION_KEY = 'workspace_society_id';

    protected ?Society $cached = null;

    /** True when society-owned queries must be restricted. */
    public function enforced(): bool
    {
        return Auth::hasUser();
    }

    public function id(): ?int
    {
        if (! Auth::hasUser()) {
            return null;
        }

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $request = request();
            $id = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

            return $id ? (int) $id : null;
        }

        return $user->society_id ? (int) $user->society_id : null;
    }

    public function society(): ?Society
    {
        $id = $this->id();

        if ($id === null) {
            return null;
        }

        if ($this->cached === null || $this->cached->id !== $id) {
            $this->cached = Society::find($id);
        }

        return $this->cached;
    }
}
