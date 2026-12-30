<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeeklyReportItem extends Model
{
    protected $fillable = [
        'weekly_report_id',
        'user_id',
        'user_name',
        'department',
        'total',
        'days_counted',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'days_counted' => 'integer',
        ];
    }

    public function weeklyReport(): BelongsTo
    {
        return $this->belongsTo(WeeklyReport::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
