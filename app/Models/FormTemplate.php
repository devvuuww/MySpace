<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormTemplate extends Model
{
    use HasFactory;

    public const ROOM_PERMISSION_FORM = 'ROOM_PERMISSION_FORM';
    public const WORK_PERMIT_FORM = 'WORK_PERMIT_FORM';
    public const JSA = 'JSA';
    public const GOODS_IN_OUT_FORM = 'GOODS_IN_OUT_FORM';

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
}
