<?php

namespace App\Services;

use App\Models\CountEntry;
use App\Models\CounterSwitch;
use App\Models\DailyReport;
use App\Models\Notification;
use App\Models\User;
use App\Support\DiseaseType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CountService
{
    public function __construct(
        private NotificationService $notifier,
        private WeeklyReportService $weekly,
    ) {}

    public function reportFor(User $user, CarbonInterface|string|null $date = null): ?DailyReport
    {
        $day = $this->normalizeDay($date);

        return DailyReport::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', $day->toDateString())
            ->first();
    }

    public function ensureReport(User $user, CarbonInterface|string|null $date = null): ?DailyReport
    {
        $day = $this->normalizeDay($date);
        $now = Workday::now();

        if (! Workday::isWorkday($day)) {
            return null;
        }

        if ($day->greaterThan($now->startOfDay())) {
            return null;
        }

        $override = $day->isSameDay($now) ? Workday::override($day) : null;

        if ($override !== null && ! $override->is_open) {
            return $this->reportFor($user, $day);
        }

        if ($override === null && $day->isSameDay($now) && $now->lessThan(Workday::opensAt($now))) {
            return null;
        }

        $report = $this->reportFor($user, $day);

        if ($report !== null) {
            return $report;
        }

        $status = ($override !== null && $override->is_open)
            || ($day->isSameDay($now) && $now->lessThan(Workday::closesAt($now)))
                ? DailyReport::STATUS_OPEN
                : DailyReport::STATUS_NOT_SUBMITTED;

        try {
            return DailyReport::create([
                'user_id' => $user->id,
                'work_date' => $day->toDateString(),
                'total' => 0,
                'status' => $status,
            ]);
        } catch (QueryException) {
            return $this->reportFor($user, $day);
        }
    }

    public function editable(DailyReport $report, ?CarbonImmutable $now = null): bool
    {
        $now ??= Workday::now();

        if (! $report->isEditable() || ! $report->work_date->isSameDay($now)) {
            return false;
        }

        $override = Workday::override($now);

        if ($override !== null) {
            return $override->is_open;
        }

        if ($report->status === DailyReport::STATUS_EXTENDED) {
            return true;
        }

        return Workday::isWorkday($now)
            && $now->greaterThanOrEqualTo(Workday::opensAt($now))
            && $now->lessThan(Workday::closesAt($now));
    }

    public function addDelta(
        User $user,
        int $delta,
        ?string $note = null,
        ?User $actor = null,
        ?string $disease = null,
        bool $isReferred = false,
    ): DailyReport {
        if ($delta === 0) {
            throw new DomainException('Enter a number different from the current count.');
        }

        return $this->mutate($user, $delta, $note, $actor, $disease, $isReferred);
    }

    /**
     * @return array{diseases: array<string, int>, referred: int}
     */
    public function diseaseBreakdown(CarbonImmutable $day, ?User $user = null): array
    {
        $entries = CountEntry::query()
            ->whereHas('dailyReport', function (Builder $query) use ($day, $user) {
                $query->whereDate('work_date', $day->toDateString());

                if ($user !== null) {
                    $query->where('user_id', $user->id);
                }
            })
            ->where('delta', '>', 0)
            ->get(['disease', 'is_referred', 'delta']);

        $diseases = array_fill_keys(DiseaseType::OPTIONS, 0);
        $referred = 0;

        foreach ($entries as $entry) {
            if ($entry->disease !== null && array_key_exists($entry->disease, $diseases)) {
                $diseases[$entry->disease] += $entry->delta;
            }

            if ($entry->is_referred) {
                $referred += $entry->delta;
            }
        }

        return [
            'diseases' => array_filter($diseases, fn (int $count) => $count > 0),
            'referred' => $referred,
        ];
    }

    public function setTotal(User $user, int $total, ?string $note = null, ?User $actor = null): DailyReport
    {
        if ($total < 0) {
            throw new DomainException('The count cannot be negative.');
        }

        $report = $this->ensureReport($user);

        if ($report === null) {
            throw new DomainException($this->unavailableMessage());
        }

        if (! $this->editable($report)) {
            throw new DomainException($this->closedMessage($report));
        }

        $delta = $total - $report->total;

        if ($delta === 0) {
            return $report;
        }

        return $this->mutate($user, $delta, $note ?? 'Manual correction', $actor);
    }

    public function submit(User $user, ?CarbonImmutable $now = null): DailyReport
    {
        $now ??= Workday::now();

        return DB::transaction(function () use ($user, $now) {
            $report = $this->ensureReport($user, $now->startOfDay());

            if ($report === null) {
                throw new DomainException($this->unavailableMessage());
            }

            $report = DailyReport::query()->lockForUpdate()->findOrFail($report->id);

            if (! $this->editable($report, $now)) {
                throw new DomainException($this->closedMessage($report));
            }

            $report->update([
                'status' => DailyReport::STATUS_SUBMITTED,
                'submitted_at' => $now,
            ]);

            $this->notifier->toAdmins(
                Notification::TYPE_DAILY_SUBMITTED,
                "{$user->name} submitted today's count",
                $this->summary($user, $report),
                $this->reportData($user, $report),
            );

            return $report->refresh();
        });
    }

    public function requestMoreTime(User $user, ?CarbonImmutable $now = null): DailyReport
    {
        $now ??= Workday::now();

        return DB::transaction(function () use ($user, $now) {
            $report = $this->ensureReport($user, $now->startOfDay());

            if ($report === null) {
                throw new DomainException($this->unavailableMessage());
            }

            $report = DailyReport::query()->lockForUpdate()->findOrFail($report->id);

            if ($report->status === DailyReport::STATUS_EXTENDED) {
                return $report;
            }

            if (! $this->editable($report, $now)) {
                throw new DomainException($this->closedMessage($report));
            }

            $report->update(['status' => DailyReport::STATUS_EXTENDED]);

            $this->notifier->toAdmins(
                Notification::TYPE_EXTENSION_REQUESTED,
                "{$user->name} needs more time",
                "{$user->departmentLabel()} · day left open for you to close",
                $this->reportData($user, $report) + ['total' => $report->total],
            );

            return $report->refresh();
        });
    }

    /**
     * Turns today's counter on by admin wish: opens the panel immediately,
     * regardless of the 08:30–17:30 window, and reopens staff days that were
     * already marked not submitted. Submitted and absent days stay as they are.
     *
     * @return array{date: string, reopened: int}
     */
    public function turnCounterOn(User $admin, ?CarbonImmutable $now = null): array
    {
        $now ??= Workday::now();
        $day = $now->startOfDay();

        $this->assertCounterSwitchable($day);

        return DB::transaction(function () use ($day, $admin) {
            $dateString = $day->toDateString();

            CounterSwitch::query()->updateOrCreate(
                ['work_date' => $dateString],
                ['is_open' => true, 'set_by' => $admin->id],
            );

            $reopened = DailyReport::query()
                ->whereDate('work_date', $dateString)
                ->where('status', DailyReport::STATUS_NOT_SUBMITTED)
                ->update([
                    'status' => DailyReport::STATUS_OPEN,
                    'submitted_at' => null,
                    'closed_by' => null,
                    'note' => null,
                ]);

            return ['date' => $dateString, 'reopened' => $reopened];
        });
    }

    /**
     * Turns today's counter off by admin wish and closes the day immediately:
     * staff who recorded anything (or asked for more time) are submitted and
     * everyone else is marked not submitted.
     *
     * @return array{date: string, submitted: int, not_submitted: int}
     */
    public function turnCounterOff(User $admin, ?CarbonImmutable $now = null): array
    {
        $now ??= Workday::now();
        $day = $now->startOfDay();

        $this->assertCounterSwitchable($day);

        $stats = DB::transaction(function () use ($day, $admin, $now) {
            $dateString = $day->toDateString();

            CounterSwitch::query()->updateOrCreate(
                ['work_date' => $dateString],
                ['is_open' => false, 'set_by' => $admin->id],
            );

            $stats = ['date' => $dateString, 'submitted' => 0, 'not_submitted' => 0];
            $staff = User::query()->staff()->where('active', true)->ordered()->get();

            foreach ($staff as $user) {
                $report = $this->reportFor($user, $day);

                if ($report === null) {
                    try {
                        $report = DailyReport::create([
                            'user_id' => $user->id,
                            'work_date' => $dateString,
                            'total' => 0,
                            'status' => DailyReport::STATUS_NOT_SUBMITTED,
                        ]);
                    } catch (QueryException) {
                        // Another request touched this report at the same moment.
                        $report = $this->reportFor($user, $day);
                    }
                }

                if ($report === null) {
                    continue;
                }

                if (in_array($report->status, [DailyReport::STATUS_OPEN, DailyReport::STATUS_EXTENDED], true)) {
                    if ($report->entries()->exists()) {
                        $report->update([
                            'status' => DailyReport::STATUS_SUBMITTED,
                            'submitted_at' => $now,
                            'closed_by' => $admin->id,
                        ]);
                    } else {
                        $report->update(['status' => DailyReport::STATUS_NOT_SUBMITTED]);
                    }
                }

                if ($report->status === DailyReport::STATUS_SUBMITTED) {
                    $stats['submitted']++;
                } elseif ($report->status === DailyReport::STATUS_NOT_SUBMITTED) {
                    $stats['not_submitted']++;
                }
            }

            return $stats;
        });

        $this->weekly->refreshIfExistsForDate($day);

        return $stats;
    }

    /**
     * Closes a workday that has already ended: staff who recorded anything get
     * auto-submitted, everyone else is marked not submitted. Extended days and
     * days already closed are left untouched. Safe to run repeatedly.
     *
     * @return array<string, mixed>
     */
    public function autoCloseDay(CarbonImmutable $day, ?CarbonImmutable $now = null): array
    {
        $day = $day->startOfDay();
        $now ??= Workday::now();

        if (! Workday::isWorkday($day) || $now->lessThan(Workday::closesAt($day))) {
            return ['date' => $day->toDateString(), 'skipped' => true];
        }

        $override = Workday::override($day);

        if ($override !== null && $override->is_open && $day->isSameDay($now)) {
            return ['date' => $day->toDateString(), 'skipped' => true];
        }

        $stats = [
            'date' => $day->toDateString(),
            'auto_submitted' => 0,
            'not_submitted' => 0,
            'already_closed' => 0,
        ];

        $staff = User::query()->staff()->where('active', true)->ordered()->get();

        foreach ($staff as $user) {
            $report = $this->reportFor($user, $day);

            if ($report === null) {
                try {
                    DailyReport::create([
                        'user_id' => $user->id,
                        'work_date' => $day->toDateString(),
                        'total' => 0,
                        'status' => DailyReport::STATUS_NOT_SUBMITTED,
                    ]);
                } catch (QueryException) {
                    // Another request closed the day at the same moment.
                }

                $stats['not_submitted']++;

                continue;
            }

            if ($report->status !== DailyReport::STATUS_OPEN) {
                $stats['already_closed']++;

                continue;
            }

            if ($report->entries()->exists()) {
                $report->update([
                    'status' => DailyReport::STATUS_SUBMITTED,
                    'submitted_at' => $now,
                ]);

                $this->notifier->toAdmins(
                    Notification::TYPE_AUTO_SUBMITTED,
                    "{$user->name}'s day was auto-submitted",
                    $this->summary($user, $report).' · no submit pressed before 17:30',
                    $this->reportData($user, $report),
                );

                $stats['auto_submitted']++;
            } else {
                $report->update(['status' => DailyReport::STATUS_NOT_SUBMITTED]);
                $stats['not_submitted']++;
            }
        }

        return $stats;
    }

    /**
     * Closes any workday in the recent past whose cutoff has passed.
     *
     * @return list<array<string, mixed>>
     */
    public function catchUp(int $days = 3, ?CarbonImmutable $now = null): array
    {
        $now ??= Workday::now();
        $results = [];

        for ($i = $days; $i >= 0; $i--) {
            $day = $now->subDays($i)->startOfDay();

            if (! Workday::isWorkday($day) || $now->lessThan(Workday::closesAt($day))) {
                continue;
            }

            $results[] = $this->autoCloseDay($day, $now);
        }

        return $results;
    }

    public function closeByAdmin(DailyReport $report, User $admin, string $action, ?string $note = null): DailyReport
    {
        if (! in_array($action, ['submit', 'absent'], true)) {
            throw new DomainException('Unknown action.');
        }

        $now = Workday::now();

        $report = DB::transaction(function () use ($report, $admin, $action, $note, $now) {
            $report = DailyReport::query()->lockForUpdate()->findOrFail($report->id);

            if (in_array($report->status, [
                DailyReport::STATUS_SUBMITTED,
                DailyReport::STATUS_ABSENT,
                DailyReport::STATUS_HOLIDAY,
            ], true)) {
                throw new DomainException('This day is already closed.');
            }

            if ($report->status === DailyReport::STATUS_OPEN && $now->lt(Workday::closesAt($report->work_date))) {
                throw new DomainException('This day is still in progress. It can be closed after 17:30.');
            }

            if ($action === 'absent') {
                $report->update([
                    'status' => DailyReport::STATUS_ABSENT,
                    'total' => 0,
                    'submitted_at' => null,
                    'closed_by' => $admin->id,
                    'note' => $note,
                ]);
            } else {
                if ($report->status === DailyReport::STATUS_NOT_SUBMITTED) {
                    throw new DomainException('Nothing was counted on this day. Mark the staff member absent instead.');
                }

                $report->update([
                    'status' => DailyReport::STATUS_SUBMITTED,
                    'submitted_at' => $now,
                    'closed_by' => $admin->id,
                    'note' => $note,
                ]);
            }

            return $report->refresh();
        });

        $this->weekly->refreshIfExistsForDate($report->work_date);

        return $report;
    }

    public function applyHoliday(CarbonInterface|string $day): void
    {
        $date = $this->normalizeDay($day);

        DailyReport::query()->whereDate('work_date', $date->toDateString())->delete();

        $this->weekly->refreshIfExistsForDate($date);
    }

    /**
     * @return array<string, mixed>
     */
    public function dayOverview(CarbonImmutable $day): array
    {
        $now = Workday::now();
        $dateString = $day->toDateString();
        $isWeekend = Workday::isWeekend($day);
        $isHoliday = ! $isWeekend && Workday::isHoliday($day);
        $isWorkday = ! $isWeekend && ! $isHoliday;

        $staff = User::query()->staff()
            ->where(function (Builder $query) use ($dateString) {
                $query->where('active', true)
                    ->orWhereHas('dailyReports', fn (Builder $q) => $q->whereDate('work_date', $dateString));
            })
            ->ordered()
            ->get();

        $reports = DailyReport::query()
            ->whereDate('work_date', $dateString)
            ->get()
            ->keyBy('user_id');

        $cards = [];
        $counts = array_fill_keys([
            DailyReport::STATUS_OPEN,
            DailyReport::STATUS_SUBMITTED,
            DailyReport::STATUS_EXTENDED,
            DailyReport::STATUS_NOT_SUBMITTED,
            DailyReport::STATUS_ABSENT,
            DailyReport::STATUS_HOLIDAY,
            DailyReport::STATUS_WEEKEND,
            DailyReport::STATUS_UPCOMING,
        ], 0);
        $departments = [];
        $total = 0;

        foreach ($staff as $user) {
            $report = $reports->get($user->id);
            $status = $report?->status ?? $this->derivedStatus($day, $now, $isWeekend, $isHoliday);
            $count = $report?->total ?? 0;

            if (in_array($status, [
                DailyReport::STATUS_SUBMITTED,
                DailyReport::STATUS_EXTENDED,
                DailyReport::STATUS_OPEN,
            ], true)) {
                $total += $count;
                $label = $user->departmentLabel();
                $departments[$label] = ($departments[$label] ?? 0) + $count;
            }

            $counts[$status]++;

            $cards[] = [
                'user' => $user,
                'report' => $report,
                'status' => $status,
                'total' => $count,
                'can_close' => $report !== null && (
                    $status === DailyReport::STATUS_EXTENDED
                    || ($status === DailyReport::STATUS_OPEN && Workday::closesAtHasPassed($day, $now))
                ),
                'can_mark_absent' => ($report !== null && in_array($status, [
                    DailyReport::STATUS_EXTENDED,
                    DailyReport::STATUS_NOT_SUBMITTED,
                ], true)) || ($report === null && $status === DailyReport::STATUS_NOT_SUBMITTED),
            ];
        }

        return [
            'date' => $day,
            'now' => $now,
            'isWorkday' => $isWorkday,
            'isWeekend' => $isWeekend,
            'isHoliday' => $isHoliday,
            'cards' => $cards,
            'counts' => $counts,
            'total' => $total,
            'departments' => $departments,
            'breakdown' => $this->diseaseBreakdown($day),
            'staffCount' => count($cards),
        ];
    }

    private function mutate(
        User $user,
        int $delta,
        ?string $note,
        ?User $actor,
        ?string $disease = null,
        bool $isReferred = false,
    ): DailyReport {
        return DB::transaction(function () use ($user, $delta, $note, $actor, $disease, $isReferred) {
            $report = $this->ensureReport($user);

            if ($report === null) {
                throw new DomainException($this->unavailableMessage());
            }

            $report = DailyReport::query()->lockForUpdate()->findOrFail($report->id);

            if (! $this->editable($report)) {
                throw new DomainException($this->closedMessage($report));
            }

            $newTotal = $report->total + $delta;

            if ($newTotal < 0) {
                throw new DomainException('The count cannot go below zero.');
            }

            $report->entries()->create([
                'delta' => $delta,
                'disease' => $delta > 0 ? $disease : null,
                'is_referred' => $delta > 0 && $isReferred,
                'note' => $note,
                'created_by' => $actor?->id ?? $user->id,
            ]);

            $report->total = $newTotal;
            $report->save();

            return $report->refresh();
        });
    }

    private function derivedStatus(
        CarbonImmutable $day,
        CarbonImmutable $now,
        bool $isWeekend,
        bool $isHoliday,
    ): string {
        if ($isWeekend) {
            return DailyReport::STATUS_WEEKEND;
        }

        if ($isHoliday) {
            return DailyReport::STATUS_HOLIDAY;
        }

        if ($day->greaterThan($now->startOfDay())) {
            return DailyReport::STATUS_UPCOMING;
        }

        if ($day->isSameDay($now)) {
            $override = Workday::override($day);

            if ($override !== null) {
                return $override->is_open
                    ? DailyReport::STATUS_OPEN
                    : DailyReport::STATUS_NOT_SUBMITTED;
            }

            if ($now->lessThan(Workday::opensAt($day))) {
                return DailyReport::STATUS_UPCOMING;
            }

            if ($now->lessThan(Workday::closesAt($day))) {
                return DailyReport::STATUS_OPEN;
            }
        }

        return DailyReport::STATUS_NOT_SUBMITTED;
    }

    private function assertCounterSwitchable(CarbonImmutable $day): void
    {
        if (Workday::isWorkday($day)) {
            return;
        }

        throw new DomainException(Workday::isWeekend($day)
            ? 'The counter cannot be switched during the weekend.'
            : 'The counter cannot be switched during a holiday.');
    }

    private function unavailableMessage(): string
    {
        $today = Workday::today();

        if (! Workday::isWorkday($today)) {
            return 'Today is not a working day.';
        }

        $override = Workday::override($today);

        if ($override !== null && ! $override->is_open) {
            return 'The admin has switched the counter off.';
        }

        return 'The panel is closed outside working hours (08:30–17:30).';
    }

    private function closedMessage(DailyReport $report): string
    {
        $today = Workday::today();
        $override = $report->work_date->isSameDay($today) ? Workday::override($today) : null;

        if ($override !== null && ! $override->is_open) {
            return 'The admin has switched the counter off.';
        }

        return match ($report->status) {
            DailyReport::STATUS_SUBMITTED => "Today's count has already been submitted.",
            DailyReport::STATUS_EXTENDED => 'The admin has closed this day.',
            DailyReport::STATUS_ABSENT => 'This day has been marked absent.',
            DailyReport::STATUS_NOT_SUBMITTED => "Today's count is closed.",
            DailyReport::STATUS_HOLIDAY => 'Today is a holiday.',
            default => 'The panel is closed outside working hours (08:30–17:30).',
        };
    }

    private function summary(User $user, DailyReport $report): string
    {
        return "{$user->departmentLabel()} · {$report->total} ".Str::plural('patient', $report->total).' treated';
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(User $user, DailyReport $report): array
    {
        return [
            'daily_report_id' => $report->id,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'department' => $user->departmentLabel(),
            'work_date' => $report->work_date->toDateString(),
            'total' => $report->total,
        ];
    }

    private function normalizeDay(CarbonInterface|string|null $date): CarbonImmutable
    {
        if (is_string($date)) {
            $parsed = Workday::parseDate($date);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::instance($date)->setTimezone(Workday::TIMEZONE)->startOfDay();
        }

        return Workday::today();
    }
}
