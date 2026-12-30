<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\Notification;
use App\Models\User;
use App\Models\WeeklyReport;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class WeeklyReportService
{
    public function __construct(private NotificationService $notifier) {}

    /**
     * Weeks run Thursday through Wednesday.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function weekFor(CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->toDateString(), Workday::TIMEZONE)->startOfDay();
        $offset = ($day->dayOfWeek - CarbonInterface::THURSDAY + 7) % 7;
        $start = $day->subDays($offset);

        return [$start, $start->addDays(6)];
    }

    /**
     * @return array{0: WeeklyReport, 1: bool} The report and whether anything changed.
     */
    public function generateForWeek(CarbonInterface $date, ?CarbonImmutable $now = null): array
    {
        [$start, $end] = $this->weekFor($date);
        $now ??= Workday::now();

        $reportGroups = DailyReport::query()
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status', DailyReport::COUNTED_STATUSES)
            ->get()
            ->groupBy('user_id');

        $staff = User::query()->staff()->ordered()->get();
        $newItems = [];

        foreach ($staff as $user) {
            $group = $reportGroups->get($user->id);

            if (! $user->active && $group === null) {
                continue;
            }

            $newItems[] = [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'department' => $user->departmentLabel(),
                'total' => $group ? (int) $group->sum('total') : 0,
                'days_counted' => $group ? $group->count() : 0,
            ];
        }

        $grandTotal = (int) array_sum(array_column($newItems, 'total'));
        $existing = WeeklyReport::query()->whereDate('week_start', $start->toDateString())->first();

        if ($existing !== null) {
            $oldItems = $existing->items->map(fn ($item) => [
                'user_id' => $item->user_id,
                'user_name' => $item->user_name,
                'department' => $item->department,
                'total' => $item->total,
                'days_counted' => $item->days_counted,
            ])->all();

            if ($existing->total === $grandTotal && $this->snapshot($oldItems) === $this->snapshot($newItems)) {
                return [$existing, false];
            }
        }

        $report = DB::transaction(function () use ($start, $end, $grandTotal, $newItems, $now) {
            $report = WeeklyReport::updateOrCreate(
                ['week_start' => $start->toDateString()],
                ['week_end' => $end->toDateString(), 'total' => $grandTotal, 'generated_at' => $now],
            );

            $report->items()->delete();

            foreach ($newItems as $item) {
                $report->items()->create($item);
            }

            return $report;
        });

        return [$report->load('items'), true];
    }

    /**
     * Generates every week whose Wednesday 20:00 cutoff has passed and notifies
     * admins when a report is created or its numbers change.
     *
     * @return list<string> Week start dates that changed.
     */
    public function generateDue(?CarbonImmutable $now = null): array
    {
        $now ??= Workday::now();
        $changedWeeks = [];

        for ($i = 0; $i < 12; $i++) {
            [$start, $end] = $this->weekFor($now->subWeeks($i));

            if ($now->lt($end->setTime(20, 0))) {
                continue;
            }

            $exists = WeeklyReport::query()->whereDate('week_start', $start->toDateString())->exists();

            if (! $exists) {
                $hasData = DailyReport::query()
                    ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
                    ->whereIn('status', DailyReport::COUNTED_STATUSES)
                    ->exists();

                if (! $hasData) {
                    continue;
                }
            }

            [$report, $changed] = $this->generateAndNotify($start, $now);

            if ($changed) {
                $changedWeeks[] = $start->toDateString();
            }
        }

        return $changedWeeks;
    }

    /**
     * @return array{0: WeeklyReport, 1: bool}
     */
    public function generateAndNotify(CarbonInterface $date, ?CarbonImmutable $now = null): array
    {
        [$start] = $this->weekFor($date);
        $existing = WeeklyReport::query()->whereDate('week_start', $start->toDateString())->exists();

        [$report, $changed] = $this->generateForWeek($start, $now);

        if ($changed) {
            $this->notifyAdmins($report, $existing);
        }

        return [$report, $changed];
    }

    public function refreshIfExistsForDate(CarbonInterface $date): void
    {
        [$start] = $this->weekFor($date);

        if (WeeklyReport::query()->whereDate('week_start', $start->toDateString())->exists()) {
            $this->generateForWeek($start, Workday::now());
        }
    }

    private function notifyAdmins(WeeklyReport $report, bool $updated): void
    {
        $verb = $updated ? 'updated' : 'ready';

        $this->notifier->toAdmins(
            Notification::TYPE_WEEKLY_REPORT,
            "Weekly report {$verb}: {$report->total} patients",
            'Week of '.$report->label().' · '.$report->items->count().' staff',
            [
                'weekly_report_id' => $report->id,
                'week_start' => $report->week_start->toDateString(),
                'week_end' => $report->week_end->toDateString(),
                'total' => $report->total,
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<int, mixed>>
     */
    private function snapshot(array $items): array
    {
        return collect($items)
            ->map(fn (array $item) => [
                (int) $item['user_id'],
                (string) $item['user_name'],
                (string) $item['department'],
                (int) $item['total'],
                (int) $item['days_counted'],
            ])
            ->sortBy(0)
            ->values()
            ->all();
    }
}
