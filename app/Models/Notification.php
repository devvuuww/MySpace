<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const RECEIVED = 'RECEIVED';
    public const APPROVED = 'APPROVED';
    public const REJECTED = 'REJECTED';
    public const CANCELLED = 'CANCELLED';
    public const CHECK_IN_REMINDER = 'CHECK_IN_REMINDER';
    public const NO_SHOW_RELEASED = 'NO_SHOW_RELEASED';
    public const BLACKLIST_APPLIED = 'BLACKLIST_APPLIED';
    public const DAILY_RECAP = 'DAILY_RECAP';

    public const SENT = 'SENT';
    public const FAILED = 'FAILED';

    public const STATUS_SENT = 'SENT';
    public const STATUS_FAILED = 'FAILED';

    protected $table = 'notifications';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'request_id',
        'notification_type',
        'subject',
        'sent_at',
        'send_status',
        'error_message',
        'dedupe_key',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'request_id' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class, 'request_id');
    }
}
