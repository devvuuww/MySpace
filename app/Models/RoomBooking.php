<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RoomBooking extends Model
{
    use HasFactory;

    public const STUDENT = 'STUDENT';
    public const ORGANIZATION = 'ORGANIZATION';
    public const LECTURER = 'LECTURER';
    public const STAFF = 'STAFF';

    public const PENDING = Request::PENDING;
    public const APPROVED = Request::APPROVED;
    public const REJECTED = Request::REJECTED;
    public const CANCELLED = Request::CANCELLED;
    public const RELEASED = Request::RELEASED;

    protected $table = 'room_bookings';

    protected $primaryKey = 'request_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $with = ['request'];

    protected $fillable = [
        'request_id',
        'room_id',
        'event_name',
        'event_type_id',
        'description',
        'participant_count',
        'event_date',
        'start_time',
        'end_time',
        'requester_type',
        'room_setup',
        'setup_note',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'room_id' => 'integer',
            'event_type_id' => 'integer',
            'participant_count' => 'integer',
            'event_date' => 'date',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'request_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class, 'event_type_id');
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(EventActivity::class, 'booking_activities', 'request_id', 'event_activity_id');
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(EquipmentItem::class, 'booking_equipment', 'request_id', 'equipment_item_id')
            ->withPivot(['id', 'quantity', 'usage_location']);
    }

    public function bookingEquipment(): HasMany
    {
        return $this->hasMany(BookingEquipment::class, 'request_id', 'request_id');
    }

    public function bookingEquipments(): HasMany
    {
        return $this->bookingEquipment();
    }

    public function auditorium(): HasOne
    {
        return $this->hasOne(AuditoriumRequirement::class, 'request_id', 'request_id');
    }

    public function auditoriumRequirement(): HasOne
    {
        return $this->auditorium();
    }

    public function vendor(): HasOne
    {
        return $this->hasOne(VendorInfo::class, 'request_id', 'request_id');
    }

    public function vendorInfo(): HasOne
    {
        return $this->vendor();
    }

    public function checkIn(): HasOne
    {
        return $this->hasOne(CheckIn::class, 'request_id', 'request_id');
    }

    public function classroomVerification(): HasOne
    {
        return $this->hasOne(ClassroomVerification::class, 'request_id', 'request_id');
    }

    public function setupResponse(): HasOne
    {
        return $this->hasOne(SetupResponse::class, 'request_id', 'request_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'request_id', 'request_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class, 'request_id', 'request_id');
    }

    public function violation(): HasOne
    {
        return $this->hasOne(Violation::class, 'request_id', 'request_id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(Violation::class, 'request_id', 'request_id');
    }

    public function getIdAttribute(): ?int
    {
        return $this->request_id;
    }

    public function getReferenceNoAttribute(): ?string
    {
        return $this->attributes['reference_no'] ?? $this->getRelationValue('request')?->reference_no;
    }

    public function getStatusAttribute(): ?string
    {
        return $this->attributes['status'] ?? $this->getRelationValue('request')?->status;
    }

    public function getSubmittedAtAttribute()
    {
        return $this->getRelationValue('request')?->submitted_at;
    }

    public function getCreatedAtAttribute()
    {
        return $this->getRelationValue('request')?->created_at ?? $this->getRelationValue('request')?->submitted_at;
    }

    public function getUpdatedAtAttribute()
    {
        return $this->getRelationValue('request')?->updated_at ?? $this->getRelationValue('request')?->submitted_at;
    }

    public function getRejectionReasonAttribute(): ?string
    {
        return $this->getRelationValue('request')?->rejection_reason;
    }

    public function getRequesterIdAttribute(): ?int
    {
        return $this->getRelationValue('request')?->requester_id;
    }

    public function getUserIdAttribute(): ?int
    {
        return $this->getRelationValue('request')?->requester_id;
    }

    public function getUserAttribute(): ?User
    {
        return $this->getRelationValue('request')?->requester;
    }

    public function getRequesterAttribute(): ?User
    {
        return $this->getRelationValue('request')?->requester;
    }

    public function getHasVendorAttribute(): bool
    {
        return $this->getRelationValue('vendor') !== null;
    }

    public function getCheckInAtAttribute()
    {
        return $this->getRelationValue('checkIn')?->check_in_time;
    }

    public function getFlaggedAtAttribute()
    {
        return $this->getRelationValue('classroomVerification')?->flagged_at;
    }

    public function getVerificationResultAttribute(): ?string
    {
        return $this->getRelationValue('classroomVerification')?->result;
    }

    public function getSetupAgreedAttribute(): bool
    {
        return $this->getRelationValue('setupResponse')?->response === SetupResponse::AGREED;
    }

    public function getAttribute($key)
    {
        if ($key === 'event_type') {
            return $this->getRelationValue('eventType')?->name ?? '';
        }

        return parent::getAttribute($key);
    }
}
