<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Request extends Model
{
    use HasFactory;

    public const ROOM_BOOKING = 'ROOM_BOOKING';
    public const BANNER_REQUEST = 'BANNER_REQUEST';

    public const TYPE_ROOM_BOOKING = 'ROOM_BOOKING';
    public const TYPE_BANNER_REQUEST = 'BANNER_REQUEST';

    public const PENDING = 'PENDING';
    public const APPROVED = 'APPROVED';
    public const REJECTED = 'REJECTED';
    public const CANCELLED = 'CANCELLED';
    public const RELEASED = 'RELEASED';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_RELEASED = 'RELEASED';

    protected $table = 'requests';

    protected $fillable = [
        'reference_no',
        'request_type',
        'requester_id',
        'reviewed_by',
        'status',
        'submitted_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'requester_id' => 'integer',
            'reviewed_by' => 'integer',
            'submitted_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function roomBooking(): HasOne
    {
        return $this->hasOne(RoomBooking::class, 'request_id');
    }

    public function bannerRequest(): HasOne
    {
        return $this->hasOne(BannerRequest::class, 'request_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class, 'request_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'request_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'request_id');
    }
}
