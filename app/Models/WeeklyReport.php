<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyReport extends Model
{
    protected $fillable = [
        'week_start',
        'week_end',
        'total',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => DateOnly::class,
            'week_end' => DateOnly::class,
            'total' => 'integer',
            'generated_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(WeeklyReportItem::class);
    }

    public function label(): string
    {
        return $this->week_start->format('D, d M Y').' – '.$this->week_end->format('D, d M Y');
    }

    /**
     * @return array<string, int>
     */
    public function departmentTotals(): array
    {
        return $this->items
            ->groupBy('department')
            ->map(fn ($items) => (int) $items->sum('total'))
            ->all();
    }
}
