<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorInfo extends Model
{
    use HasFactory;

    protected $table = 'vendor_infos';

    protected $primaryKey = 'request_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'vendor_company',
        'pic_name',
        'rules_confirmed',
        'has_goods_in_out',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'rules_confirmed' => 'boolean',
            'has_goods_in_out' => 'boolean',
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

    public function getGoodsInOutAttribute(): bool
    {
        return (bool) $this->has_goods_in_out;
    }
}
