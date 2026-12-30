<?php

namespace App\Console\Commands;

use App\Services\WeeklyReportService;
use App\Services\Workday;
use Illuminate\Console\Command;

class GenerateWeeklyReport extends Command
{
    protected $signature = 'weekly:generate {--week= : Any date (Y-m-d) inside the week to generate}';

    protected $description = 'Generate due weekly reports (Thursday to Wednesday) and notify admins';

    public function handle(WeeklyReportService $weekly): int
    {
        $weekOption = $this->option('week');

        if (is_string($weekOption) && $weekOption !== '') {
            $date = Workday::parseDate($weekOption);

            if ($date === null) {
                $this->error('Invalid date. Use Y-m-d.');

                return self::FAILURE;
            }

            [$report, $changed] = $weekly->generateAndNotify($date);
            $this->line("Week {$report->week_start->toDateString()} – {$report->week_end->toDateString()}: total {$report->total} (".($changed ? 'updated' : 'unchanged').')');

            return self::SUCCESS;
        }

        $changedWeeks = $weekly->generateDue();

        if ($changedWeeks === []) {
            $this->line('No weekly reports needed changes.');
        }

        foreach ($changedWeeks as $weekStart) {
            $this->line("Generated weekly report for week starting {$weekStart}.");
        }

        return self::SUCCESS;
    }
}
