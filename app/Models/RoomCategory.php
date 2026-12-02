<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomCategory extends Model
{
    use HasFactory;

    public const AUDITORIUM = 'AUDITORIUM';
    public const CLASSROOM = 'CLASSROOM';
    public const COMPUTER_LABORATORY = 'COMPUTER_LABORATORY';
    public const DISCUSSION_ROOM = 'DISCUSSION_ROOM';
    public const LOBBY = 'LOBBY';
    public const MEETING_ROOM = 'MEETING_ROOM';
    public const OUTDOOR_AREA = 'OUTDOOR_AREA';
    public const PRACTICAL_CLASSROOM = 'PRACTICAL_CLASSROOM';
    public const SPORTS_FACILITY = 'SPORTS_FACILITY';
    public const STUDIO_CLASSROOM = 'STUDIO_CLASSROOM';
    public const WORKSPACE = 'WORKSPACE';
    public const LABORATORY = 'LABORATORY';

    protected $table = 'room_categories';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'default_lead_days',
        'is_auditorium',
        'requires_checkin',
    ];

    protected function casts(): array
    {
        return [
            'default_lead_days' => 'integer',
            'is_auditorium' => 'boolean',
            'requires_checkin' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'category_id');
    }

    public function __toString(): string
    {
        return (string) ($this->name ?? $this->code ?? '');
    }
}
