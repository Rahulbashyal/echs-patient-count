<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyReport extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_EXTENDED = 'extended';

    public const STATUS_NOT_SUBMITTED = 'not_submitted';

    public const STATUS_ABSENT = 'absent';

    public const STATUS_HOLIDAY = 'holiday';

    public const STATUS_WEEKEND = 'weekend';

    public const STATUS_UPCOMING = 'upcoming';

    public const COUNTED_STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_EXTENDED,
    ];

    public const EDITABLE_STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_EXTENDED,
    ];

    protected $fillable = [
        'user_id',
        'work_date',
        'total',
        'status',
        'submitted_at',
        'closed_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => DateOnly::class,
            'total' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CountEntry::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    public function countsTowardTotal(): bool
    {
        return in_array($this->status, self::COUNTED_STATUSES, true);
    }

    /**
     * @return array{label: string, classes: string}
     */
    public static function statusMeta(string $status): array
    {
        return match ($status) {
            self::STATUS_OPEN => ['label' => 'Open', 'classes' => 'bg-sky-50 text-sky-700 ring-sky-600/20'],
            self::STATUS_SUBMITTED => ['label' => 'Submitted', 'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            self::STATUS_EXTENDED => ['label' => 'Needs more time', 'classes' => 'bg-amber-50 text-amber-800 ring-amber-600/25'],
            self::STATUS_NOT_SUBMITTED => ['label' => 'Not submitted', 'classes' => 'bg-rose-50 text-rose-700 ring-rose-600/20'],
            self::STATUS_ABSENT => ['label' => 'Absent', 'classes' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
            self::STATUS_HOLIDAY => ['label' => 'Holiday', 'classes' => 'bg-violet-50 text-violet-700 ring-violet-600/20'],
            self::STATUS_WEEKEND => ['label' => 'Weekend', 'classes' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
            self::STATUS_UPCOMING => ['label' => 'Upcoming', 'classes' => 'bg-slate-100 text-slate-500 ring-slate-400/20'],
            default => ['label' => ucfirst(str_replace('_', ' ', $status)), 'classes' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        };
    }
}
