<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SECRETARY = 'secretary';

    public const ROLE_CHAIRMAN = 'chairman';

    public const ROLE_STAFF = 'staff';

    public const ROLE_RESIDENT = 'resident';

    /** Roles with full administration inside their own society. */
    public const MANAGER_ROLES = [self::ROLE_ADMIN, self::ROLE_SECRETARY, self::ROLE_CHAIRMAN];

    /** Roles that can be created from "Add a team member". */
    public const TEAM_ROLES = [self::ROLE_ADMIN, self::ROLE_SECRETARY, self::ROLE_CHAIRMAN, self::ROLE_STAFF];

    public const ROLE_LABELS = [
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_SECRETARY => 'Secretary',
        self::ROLE_CHAIRMAN => 'Chairman',
        self::ROLE_STAFF => 'Staff',
        self::ROLE_RESIDENT => 'Resident',
    ];

    protected $fillable = ['society_id', 'name', 'email', 'phone', 'password', 'role', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function society(): BelongsTo
    {
        return $this->belongsTo(Society::class);
    }

    public function flats(): HasMany
    {
        return $this->hasMany(Flat::class, 'owner_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function scopeInSociety(Builder $query, ?int $societyId): Builder
    {
        return $societyId === null
            ? $query->whereRaw('1 = 0')
            : $query->where('society_id', $societyId);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isManager(): bool
    {
        return in_array($this->role, self::MANAGER_ROLES, true);
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isResident(): bool
    {
        return $this->role === self::ROLE_RESIDENT;
    }

    /** Admin, Secretary, Chairman or Staff. */
    public function isTeam(): bool
    {
        return in_array($this->role, self::TEAM_ROLES, true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst($this->role);
    }
}
