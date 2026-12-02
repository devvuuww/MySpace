<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventType extends Model
{
    use HasFactory;

    protected $table = 'event_types';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
    ];

    public function roomBookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class, 'event_type_id');
    }

    public function __toString(): string
    {
        return (string) ($this->name ?? $this->code ?? '');
    }
}
