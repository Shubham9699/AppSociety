<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSociety;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tenant is a contact record attached to a flat. Tenants never sign in.
 */
class Tenant extends Model
{
    use BelongsToSociety;

    protected $fillable = ['flat_id', 'name', 'email', 'phone', 'lease_start', 'lease_end', 'agreement_path'];

    protected $hidden = ['agreement_path'];

    protected $casts = [
        'lease_start' => 'date',
        'lease_end' => 'date',
    ];

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }
}
