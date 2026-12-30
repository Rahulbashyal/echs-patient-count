<?php

namespace App\Services;

use App\Models\CalendarDay;
use App\Models\CounterSwitch;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

class Workday
{
    public const TIMEZONE = 'Asia/Kathmandu';

    public const OPENS_AT = '08:30';

    public const CLOSES_AT = '17:30';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    public static function parseDate(?string $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, self::TIMEZONE);
        } catch (Throwable) {
            return null;
        }

        if ($date === false || $date === null || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date->startOfDay();
    }

    public static function isWeekend(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeek, [CarbonInterface::SATURDAY, CarbonInterface::SUNDAY], true);
    }

    public static function isHoliday(CarbonInterface $date): bool
    {
        return CalendarDay::query()
            ->whereDate('date', $date->toDateString())
            ->where('type', CalendarDay::TYPE_HOLIDAY)
            ->exists();
    }

    public static function isWorkday(CarbonInterface $date): bool
    {
        return ! self::isWeekend($date) && ! self::isHoliday($date);
    }

    public static function opensAt(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString().' '.self::OPENS_AT, self::TIMEZONE);
    }

    public static function closesAt(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString().' '.self::CLOSES_AT, self::TIMEZONE);
    }

    public static function closesAtHasPassed(CarbonInterface $date, ?CarbonImmutable $now = null): bool
    {
        return ($now ?? self::now())->greaterThanOrEqualTo(self::closesAt($date));
    }

    public static function override(CarbonInterface $date): ?CounterSwitch
    {
        return CounterSwitch::query()
            ->whereDate('work_date', $date->toDateString())
            ->first();
    }

    public static function isOpen(CarbonInterface $date, ?CarbonImmutable $now = null): bool
    {
        $now ??= self::now();

        if (! self::isWorkday($date) || ! $date->isSameDay($now)) {
            return false;
        }

        $override = self::override($date);

        if ($override !== null) {
            return $override->is_open;
        }

        return $now->greaterThanOrEqualTo(self::opensAt($date))
            && $now->lessThan(self::closesAt($date));
    }

    public static function isOpenNow(?CarbonImmutable $now = null): bool
    {
        $now ??= self::now();

        return self::isOpen($now->startOfDay(), $now);
    }
}
