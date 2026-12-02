<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentItem extends Model
{
    use HasFactory;

    protected $table = 'equipment_items';

    protected $fillable = [
        'standard_name',
        'detail',
        'category',
        'photo',
        'total_stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_stock' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function bookingEquipment(): HasMany
    {
        return $this->hasMany(BookingEquipment::class, 'equipment_item_id');
    }

    public function bookingEquipments(): HasMany
    {
        return $this->bookingEquipment();
    }
}
