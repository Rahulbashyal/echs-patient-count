<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounterSwitch extends Model
{
    protected $fillable = [
        'work_date',
        'is_open',
        'set_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => DateOnly::class,
            'is_open' => 'boolean',
        ];
    }

    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
