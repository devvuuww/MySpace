<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingEquipment extends Model
{
    use HasFactory;

    protected $table = 'booking_equipment';

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'equipment_item_id',
        'quantity',
        'usage_location',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'equipment_item_id' => 'integer',
            'quantity' => 'integer',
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

    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }
}
