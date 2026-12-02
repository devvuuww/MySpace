<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassroomVerification extends Model
{
    use HasFactory;

    public const IN_USE = 'IN_USE';
    public const EMPTY = 'EMPTY';

    public const RESULT_IN_USE = 'IN_USE';
    public const RESULT_EMPTY = 'EMPTY';

    protected $table = 'classroom_verifications';

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'flagged_at',
        'verified_at',
        'verified_by',
        'result',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'verified_by' => 'integer',
            'flagged_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function roomBooking(): BelongsTo
    {
        return $this->belongsTo(RoomBooking::class, 'request_id', 'request_id');
    }

    public function booking(): BelongsTo
    {
        return $this->roomBooking();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
