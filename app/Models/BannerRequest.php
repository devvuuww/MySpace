<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BannerRequest extends Model
{
    use HasFactory;

    public const PENDING = Request::PENDING;
    public const APPROVED = Request::APPROVED;
    public const REJECTED = Request::REJECTED;

    protected $table = 'banner_requests';

    protected $primaryKey = 'request_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $with = ['request', 'bannerType', 'bannerLocation'];

    protected $fillable = [
        'request_id',
        'title',
        'banner_type_id',
        'banner_location_id',
        'banner_size',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'banner_type_id' => 'integer',
            'banner_location_id' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'request_id');
    }

    public function bannerType(): BelongsTo
    {
        return $this->belongsTo(BannerType::class, 'banner_type_id');
    }

    public function bannerLocation(): BelongsTo
    {
        return $this->belongsTo(BannerLocation::class, 'banner_location_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'request_id', 'request_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class, 'request_id', 'request_id');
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

    public function getPlacementLocationAttribute(): ?string
    {
        return $this->getRelationValue('bannerLocation')?->name;
    }

    public function getBannerSizeAttribute(): ?string
    {
        return $this->attributes['banner_size'] ?? $this->getRelationValue('bannerType')?->name;
    }
}
