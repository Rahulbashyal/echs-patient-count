<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public const TYPE_DAILY_SUBMITTED = 'daily_submitted';

    public const TYPE_AUTO_SUBMITTED = 'auto_submitted';

    public const TYPE_EXTENSION_REQUESTED = 'extension_requested';

    public const TYPE_DAY_CLOSED = 'day_closed';

    public const TYPE_WEEKLY_REPORT = 'weekly_report';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'data',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_DAILY_SUBMITTED => 'Submitted',
            self::TYPE_AUTO_SUBMITTED => 'Auto-submitted',
            self::TYPE_EXTENSION_REQUESTED => 'More time',
            self::TYPE_DAY_CLOSED => 'Day closed',
            self::TYPE_WEEKLY_REPORT => 'Weekly report',
            default => 'Update',
        };
    }

    public function typeClasses(): string
    {
        return match ($this->type) {
            self::TYPE_DAILY_SUBMITTED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::TYPE_AUTO_SUBMITTED => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::TYPE_EXTENSION_REQUESTED => 'bg-amber-50 text-amber-800 ring-amber-600/25',
            self::TYPE_DAY_CLOSED => 'bg-slate-100 text-slate-600 ring-slate-500/20',
            self::TYPE_WEEKLY_REPORT => 'bg-teal-50 text-teal-700 ring-teal-600/20',
            default => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };
    }
}
