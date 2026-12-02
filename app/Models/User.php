<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const REQUESTER = 'REQUESTER';
    public const GA_STAFF = 'GA_STAFF';
    public const ITD_ADMIN = 'ITD_ADMIN';

    public const ROLE_REQUESTER = 'REQUESTER';
    public const ROLE_GA_STAFF = 'GA_STAFF';
    public const ROLE_ITD_ADMIN = 'ITD_ADMIN';

    protected $table = 'users';

    protected $rememberTokenName = '';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'npm_nik',
        'faculty_unit_id',
        'study_program',
        'role',
        'is_profile_complete',
        'google_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'faculty_unit_id' => 'integer',
            'is_profile_complete' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function facultyUnit(): BelongsTo
    {
        return $this->belongsTo(FacultyUnit::class, 'faculty_unit_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(Request::class, 'requester_id');
    }

    public function reviewedRequests(): HasMany
    {
        return $this->hasMany(Request::class, 'reviewed_by');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(Violation::class, 'user_id');
    }

    public function blacklists(): HasMany
    {
        return $this->hasMany(Blacklist::class, 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function isRequester(): bool
    {
        return $this->role === self::REQUESTER;
    }

    public function isGaStaff(): bool
    {
        return $this->role === self::GA_STAFF;
    }

    public function isItdAdmin(): bool
    {
        return $this->role === self::ITD_ADMIN;
    }

    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    public function hasRequiredProfileFields(): bool
    {
        return ! empty($this->npm_nik) && ! empty($this->faculty_unit_id) && ! empty($this->phone);
    }

    public function isProfileComplete(): bool
    {
        return (bool) $this->is_profile_complete && $this->hasRequiredProfileFields();
    }

    public function getAttribute($key)
    {
        if ($key === 'faculty_unit') {
            return $this->getRelationValue('facultyUnit')?->name;
        }

        return parent::getAttribute($key);
    }
}
