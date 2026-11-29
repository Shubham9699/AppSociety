<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSociety;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    use BelongsToSociety;

    public const CATEGORIES = [
        'general' => 'General',
        'maintenance' => 'Maintenance',
        'meeting' => 'Meeting',
        'event' => 'Event',
        'billing' => 'Billing',
        'security' => 'Security',
    ];

    public const PRIORITIES = [
        'normal' => 'Normal',
        'important' => 'Important',
        'urgent' => 'Urgent',
    ];

    protected $fillable = ['user_id', 'title', 'category', 'priority', 'content', 'is_pinned', 'published_at'];

    protected $casts = [
        'is_pinned' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
