<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CountEntry extends Model
{
    protected $fillable = [
        'daily_report_id',
        'delta',
        'disease',
        'is_referred',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'delta' => 'integer',
            'is_referred' => 'boolean',
        ];
    }

    public function dailyReport(): BelongsTo
    {
        return $this->belongsTo(DailyReport::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
