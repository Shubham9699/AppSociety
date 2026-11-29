<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /** Keys that must never reach the audit trail. */
    protected const FORBIDDEN_KEYS = ['password', 'password_confirmation', 'proof_path', 'agreement_path', 'path', 'token'];

    public function __construct(protected SocietyContext $context) {}

    public function log(string $action, string $description, ?int $societyId = null, array $properties = [], ?int $userId = null): ActivityLog
    {
        $properties = array_diff_key($properties, array_flip(self::FORBIDDEN_KEYS));

        return ActivityLog::create([
            'society_id' => $societyId ?? $this->context->id(),
            'user_id' => $userId ?? (Auth::hasUser() ? Auth::id() : null),
            'action' => $action,
            'description' => mb_substr($description, 0, 500),
            'ip_address' => request()->ip(),
            'properties' => $properties ?: null,
        ]);
    }
}
