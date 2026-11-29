<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Platform and society audit history. Deliberately not globally scoped:
 * the Super Admin reviews it platform-wide, and society queries filter explicitly.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['society_id', 'user_id', 'action', 'description', 'ip_address', 'properties'];

    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }
}
