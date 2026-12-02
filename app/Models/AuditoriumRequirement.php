<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriumRequirement extends Model
{
    use HasFactory;

    public const NONE = 'NONE';
    public const LIVE_STREAMING = 'LIVE_STREAMING';
    public const BROADCAST = 'BROADCAST';
    public const CAMERA_AND_CABLES = 'CAMERA_AND_CABLES';

    protected $table = 'auditorium_requirements';

    protected $primaryKey = 'request_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'catering_needed',
        'musical_instruments',
        'multimedia_needs',
        'vip_guests',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'catering_needed' => 'boolean',
            'musical_instruments' => 'boolean',
            'vip_guests' => 'boolean',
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
}
