<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSociety;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Flat extends Model
{
    use BelongsToSociety;

    public const OCCUPANCIES = [
        'owner_occupied' => 'Owner occupied',
        'rented' => 'Rented',
        'vacant' => 'Vacant',
    ];

    protected $fillable = [
        'owner_id', 'wing', 'flat_number', 'floor', 'area_sqft',
        'occupancy', 'parking_slot', 'maintenance_amount',
    ];

    protected $casts = [
        'floor' => 'integer',
        'area_sqft' => 'decimal:2',
        'maintenance_amount' => 'decimal:2',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function label(): string
    {
        return $this->wing.'-'.$this->flat_number;
    }

    public function occupancyLabel(): string
    {
        return self::OCCUPANCIES[$this->occupancy] ?? ucfirst($this->occupancy);
    }
}
