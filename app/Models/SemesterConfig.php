<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SemesterConfig extends Model
{
    use HasFactory;

    protected $table = 'semester_configs';

    public $timestamps = false;

    protected $fillable = [
        'semester_name',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function blacklists(): HasMany
    {
        return $this->hasMany(Blacklist::class, 'semester_config_id');
    }

    public function getNameAttribute(): ?string
    {
        return $this->semester_name;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['semester_name'] = $value;
    }
}
