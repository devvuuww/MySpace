<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetupResponse extends Model
{
    use HasFactory;

    public const PENDING = 'PENDING';
    public const AGREED = 'AGREED';
    public const DISAGREED = 'DISAGREED';

    protected $table = 'setup_responses';

    protected $primaryKey = 'request_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'proposed_room_setup',
        'proposed_note',
        'proposed_by',
        'proposed_at',
        'response',
        'response_note',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'proposed_by' => 'integer',
            'proposed_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function roomBooking(): BelongsTo
    {
        return $this->belongsTo(RoomBooking::class, 'request_id', 'request_id');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}
