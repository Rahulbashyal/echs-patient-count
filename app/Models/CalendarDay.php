<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;

class CalendarDay extends Model
{
    public const TYPE_HOLIDAY = 'holiday';

    public const TYPE_CLOSED = 'closed';

    protected $fillable = [
        'date',
        'type',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
        ];
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_HOLIDAY ? 'Holiday' : 'Closed';
    }
}
