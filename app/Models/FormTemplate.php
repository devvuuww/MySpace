<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class FormTemplate extends Model
{
    use HasFactory;

    public const ROOM_PERMISSION_FORM = 'ROOM_PERMISSION_FORM';
    public const WORK_PERMIT_FORM = 'WORK_PERMIT_FORM';
    public const JSA = 'JSA';
    public const GOODS_IN_OUT_FORM = 'GOODS_IN_OUT_FORM';

    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png',
    ];

    public const EXTENSION_MIME_TYPES = [
        'pdf' => ['application/pdf', 'application/x-pdf'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/cdfv2', 'application/x-ole-storage'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
        ],
        'xls' => ['application/vnd.ms-excel', 'application/msexcel', 'application/vnd.ms-office', 'application/cdfv2', 'application/x-ole-storage'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/x-zip-compressed',
        ],
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png', 'image/x-png'],
    ];

    public const DOWNLOAD_CONTENT_TYPES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    protected $table = 'form_templates';

    public $timestamps = false;

    protected $fillable = [
        'template_name',
        'document_type',
        'file_name',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function getDisplayNameAttribute(): ?string
    {
        return $this->template_name;
    }

    public function getTemplateKeyAttribute(): ?string
    {
        return $this->document_type;
    }

    public function getFilePathAttribute(): ?string
    {
        return $this->file_name;
    }

    public function resolvedFullPath(): ?string
    {
        if (! $this->file_name) {
            return null;
        }

        if (Storage::disk('local')->exists($this->file_name)) {
            return Storage::disk('local')->path($this->file_name);
        }

        $demoPath = base_path('database/myspace_db/storage/' . ltrim((string) $this->file_name, '/'));
        if (file_exists($demoPath)) {
            return $demoPath;
        }

        return null;
    }

    public function isAvailable(): bool
    {
        return $this->resolvedFullPath() !== null;
    }

    public function fileFormatUpper(): ?string
    {
        if (! $this->file_name) {
            return null;
        }

        $ext = strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));

        return $ext !== '' ? strtoupper($ext) : null;
    }

    public function formattedFileSize(): ?string
    {
        $fullPath = $this->resolvedFullPath();
        if (! $fullPath || ! is_file($fullPath)) {
            return null;
        }

        $bytes = (int) @filesize($fullPath);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
