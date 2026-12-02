<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BannerType extends Model
{
    use HasFactory;

    protected $table = 'banner_types';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
    ];

    public function bannerLocations(): BelongsToMany
    {
        return $this->belongsToMany(BannerLocation::class, 'banner_type_locations', 'banner_type_id', 'banner_location_id');
    }

    public function locations(): BelongsToMany
    {
        return $this->bannerLocations();
    }

    public function bannerTypeLocations(): HasMany
    {
        return $this->hasMany(BannerTypeLocation::class, 'banner_type_id');
    }

    public function __toString(): string
    {
        return (string) ($this->name ?? $this->code ?? '');
    }
}
