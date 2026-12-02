<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BannerTypeLocation extends Model
{
    use HasFactory;

    protected $table = 'banner_type_locations';

    protected $primaryKey = 'banner_type_id';

    public array $compositeKey = ['banner_type_id', 'banner_location_id'];

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'banner_type_id',
        'banner_location_id',
    ];

    protected function casts(): array
    {
        return [
            'banner_type_id' => 'integer',
            'banner_location_id' => 'integer',
        ];
    }

    protected function setKeysForSaveQuery($query)
    {
        foreach ($this->compositeKey as $key) {
            $query->where($key, '=', $this->getOriginal($key) ?? $this->getAttribute($key));
        }

        return $query;
    }

    public function bannerType(): BelongsTo
    {
        return $this->belongsTo(BannerType::class, 'banner_type_id');
    }

    public function bannerLocation(): BelongsTo
    {
        return $this->belongsTo(BannerLocation::class, 'banner_location_id');
    }
}
