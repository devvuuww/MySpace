<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Violation extends Model
{
    use HasFactory;

    public const D_DAY_CANCELLATION = 'D_DAY_CANCELLATION';
    public const NO_SHOW = 'NO_SHOW';

    public const TYPE_D_DAY_CANCELLATION = 'D_DAY_CANCELLATION';
    public const TYPE_NO_SHOW = 'NO_SHOW';

    public const WARNING = 'WARNING';
    public const BLACKLIST = 'BLACKLIST';

    public const OUTCOME_WARNING = 'WARNING';
    public const OUTCOME_BLACKLIST = 'BLACKLIST';

    protected $table = 'violations';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'request_id',
        'violation_type',
        'confirmed_at',
        'sequence_no',
        'outcome',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'request_id' => 'integer',
            'confirmed_at' => 'datetime',
            'sequence_no' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function roomBooking(): BelongsTo
    {
        return $this->belongsTo(RoomBooking::class, 'request_id', 'request_id');
    }

    public function booking(): BelongsTo
    {
        return $this->roomBooking();
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'request_id');
    }

    public function blacklist(): HasOne
    {
        return $this->hasOne(Blacklist::class, 'violation_id');
    }

    public function getOccurredAtAttribute()
    {
        return $this->confirmed_at;
    }

    public function getBookingIdAttribute(): ?int
    {
        return $this->request_id;
    }
}
