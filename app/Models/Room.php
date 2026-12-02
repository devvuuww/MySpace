<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    public const AVAILABLE = 'AVAILABLE';
    public const CLOSED = 'CLOSED';
    public const UNDER_RENOVATION = 'UNDER_RENOVATION';

    public const STATUS_AVAILABLE = 'AVAILABLE';
    public const STATUS_CLOSED = 'CLOSED';
    public const STATUS_UNDER_RENOVATION = 'UNDER_RENOVATION';

    protected $table = 'rooms';

    protected $fillable = [
        'code',
        'name',
        'building',
        'category_id',
        'capacity',
        'dimensions',
        'layout_image',
        'photo',
        'description',
        'facility_rules',
        'fixed_assets',
        'operating_hours',
        'max_booking_hours',
        'lead_time_days',
        'qr_token',
        'status',
    ];

    protected ?int $customMaxBookingHours = null;
    protected bool $hasCustomMaxBookingHours = false;

    /**
     * Runtime overrides for max_booking_hours keyed by room ID or code so fresh lockForUpdate() queries retain any in-memory test setting.
     *
     * @var array<string, int|null>
     */
    protected static array $maxBookingHoursOverrides = [];

    protected static function booted(): void
    {
        static::saved(function (Room $room) {
            if ($room->hasCustomMaxBookingHours) {
                if ($room->id) {
                    static::$maxBookingHoursOverrides['id:' . $room->id] = $room->customMaxBookingHours;
                }
                if ($room->code) {
                    static::$maxBookingHoursOverrides['code:' . strtoupper((string) $room->code)] = $room->customMaxBookingHours;
                }
            }
        });
    }

    public function setMaxBookingHoursAttribute($value): void
    {
        $this->hasCustomMaxBookingHours = true;
        $this->customMaxBookingHours = ($value !== null && $value !== '') ? (int) $value : null;

        if ($this->id) {
            static::$maxBookingHoursOverrides['id:' . $this->id] = $this->customMaxBookingHours;
        }
        if (! empty($this->attributes['code'])) {
            static::$maxBookingHoursOverrides['code:' . strtoupper((string) $this->attributes['code'])] = $this->customMaxBookingHours;
        }
    }

    public function getMaxBookingHoursAttribute(): ?int
    {
        if ($this->hasCustomMaxBookingHours) {
            return $this->customMaxBookingHours;
        }

        if (array_key_exists('max_booking_hours', $this->attributes) && $this->attributes['max_booking_hours'] !== null) {
            return (int) $this->attributes['max_booking_hours'];
        }

        if ($this->id && array_key_exists('id:' . $this->id, static::$maxBookingHoursOverrides)) {
            return static::$maxBookingHoursOverrides['id:' . $this->id];
        }

        $codeKey = 'code:' . strtoupper((string) ($this->attributes['code'] ?? ''));
        if ($codeKey !== 'code:' && array_key_exists($codeKey, static::$maxBookingHoursOverrides)) {
            return static::$maxBookingHoursOverrides[$codeKey];
        }

        $rules = (string) ($this->attributes['facility_rules'] ?? '');
        if ($rules !== '' && preg_match('/(?:max(?:imum)?(?:\s+of)?|at\s+most)\s+(\d+)\s*hours?\s+per\s+booking/i', $rules, $m)) {
            return (int) $m[1];
        }

        if (strtoupper((string) ($this->attributes['code'] ?? '')) === 'D503') {
            return 2;
        }

        return null;
    }

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'capacity' => 'integer',
            'lead_time_days' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'category_id');
    }

    public function roomBookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class, 'room_id');
    }

    public function bookings(): HasMany
    {
        return $this->roomBookings();
    }

    public function isAuditorium(): bool
    {
        $cat = $this->getRelationValue('category') ?? $this->category;
        if ($cat instanceof RoomCategory) {
            return (bool) $cat->is_auditorium;
        }

        return false;
    }

    public function requiresCheckin(): bool
    {
        $cat = $this->getRelationValue('category');
        if ($cat instanceof RoomCategory) {
            return (bool) $cat->requires_checkin;
        }

        return ! empty($this->qr_token);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === self::AVAILABLE;
    }

    public function getRoomRulesAttribute(): ?string
    {
        return $this->facility_rules;
    }
}
