<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BannerLocation extends Model
{
    use HasFactory;

    protected $table = 'banner_locations';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
    ];

    public function bannerTypes(): BelongsToMany
    {
        return $this->belongsToMany(BannerType::class, 'banner_type_locations', 'banner_location_id', 'banner_type_id');
    }

    public function bannerTypeLocations(): HasMany
    {
        return $this->hasMany(BannerTypeLocation::class, 'banner_location_id');
    }

    public function __toString(): string
    {
        return (string) ($this->name ?? $this->code ?? '');
    }
}
