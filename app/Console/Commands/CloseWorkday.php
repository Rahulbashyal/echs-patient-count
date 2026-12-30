<?php

namespace App\Console\Commands;

use App\Services\CountService;
use App\Services\Workday;
use Illuminate\Console\Command;

class CloseWorkday extends Command
{
    protected $signature = 'workday:close {--date= : Close one specific date (Y-m-d)}';

    protected $description = 'Auto-close finished workdays: submit open counts, mark the rest not submitted';

    public function handle(CountService $counts): int
    {
        $dateOption = $this->option('date');

        if (is_string($dateOption) && $dateOption !== '') {
            $date = Workday::parseDate($dateOption);

            if ($date === null) {
                $this->error('Invalid date. Use Y-m-d.');

                return self::FAILURE;
            }

            $this->line(json_encode($counts->autoCloseDay($date), JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        foreach ($counts->catchUp() as $stats) {
            $this->line(json_encode($stats, JSON_THROW_ON_ERROR));
        }

        return self::SUCCESS;
    }
}
