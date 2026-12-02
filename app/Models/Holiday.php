<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    public const NATIONAL_HOLIDAY = 'NATIONAL_HOLIDAY';
    public const COLLECTIVE_LEAVE = 'COLLECTIVE_LEAVE';

    protected $table = 'holidays';

    protected $primaryKey = 'holiday_date';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'holiday_date',
        'name',
        'holiday_type',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
        ];
    }
}
