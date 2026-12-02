<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EventActivity extends Model
{
    use HasFactory;

    protected $table = 'event_activities';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
    ];

    public function roomBookings(): BelongsToMany
    {
        return $this->belongsToMany(RoomBooking::class, 'booking_activities', 'event_activity_id', 'request_id');
    }

    public function __toString(): string
    {
        return (string) ($this->name ?? $this->code ?? '');
    }
}
