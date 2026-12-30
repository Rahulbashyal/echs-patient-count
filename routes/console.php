<?php

use App\Services\Workday;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schedule;

Schedule::command('workday:close')
    ->weekdays()
    ->at('17:30')
    ->timezone(Workday::TIMEZONE);

Schedule::command('weekly:generate')
    ->weeklyOn(CarbonInterface::WEDNESDAY, '20:00')
    ->timezone(Workday::TIMEZONE);
