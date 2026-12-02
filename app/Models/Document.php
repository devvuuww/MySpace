<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasFactory;

    public const ROOM_PERMISSION_FORM = 'ROOM_PERMISSION_FORM';
    public const WORK_PERMIT_FORM = 'WORK_PERMIT_FORM';
    public const JSA = 'JSA';
    public const WORKER_ID = 'WORKER_ID';
    public const GOODS_IN_OUT_FORM = 'GOODS_IN_OUT_FORM';
    public const BANNER_ARTWORK = 'BANNER_ARTWORK';
    public const BANNER_APPROVAL_LETTER = 'BANNER_APPROVAL_LETTER';
    public const EVENT_LAYOUT = 'EVENT_LAYOUT';
    public const EVENT_RUNDOWN = 'EVENT_RUNDOWN';

    protected $table = 'documents';

    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'document_type',
        'file_name',
        'file_format',
        'file_size',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'request_id' => 'integer',
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'request_id');
    }

    public function getOriginalNameAttribute(): string
    {
        return basename((string) $this->file_name);
    }

    public function getStoredPathAttribute(): ?string
    {
        return $this->file_name;
    }

    public function getSizeBytesAttribute(): int
    {
        return (int) $this->file_size;
    }

    public function getMimeTypeAttribute(): string
    {
        return match (strtolower((string) $this->file_format)) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };
    }
}
