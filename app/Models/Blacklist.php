<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Blacklist extends Model
{
    use HasFactory;

    protected $table = 'blacklists';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'violation_id',
        'semester_config_id',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'violation_id' => 'integer',
            'semester_config_id' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function violation(): BelongsTo
    {
        return $this->belongsTo(Violation::class, 'violation_id');
    }

    public function semesterConfig(): BelongsTo
    {
        return $this->belongsTo(SemesterConfig::class, 'semester_config_id');
    }

    public function scopeActive(Builder $query, ?string $today = null): Builder
    {
        $todayStr = $today ?? Carbon::now('Asia/Jakarta')->toDateString();

        return $query->whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr);
    }

    public function isActiveNow(?string $today = null): bool
    {
        $todayStr = $today ?? Carbon::now('Asia/Jakarta')->toDateString();
        $start = $this->start_date instanceof Carbon ? $this->start_date->toDateString() : (string) $this->start_date;
        $end = $this->end_date instanceof Carbon ? $this->end_date->toDateString() : (string) $this->end_date;

        return $start <= $todayStr && $todayStr <= $end;
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->isActiveNow();
    }
}
