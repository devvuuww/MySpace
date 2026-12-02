<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    use HasFactory;

    protected $table = 'check_ins';

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'check_in_time',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'check_in_time' => 'datetime',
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

    public function getScannedAtAttribute()
    {
        return $this->check_in_time;
    }
}
