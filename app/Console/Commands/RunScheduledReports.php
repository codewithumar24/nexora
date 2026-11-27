<?php

namespace App\Console\Commands;

use App\Jobs\DeliverScheduledReport;
use App\Models\ReportSchedule;
use Illuminate\Console\Command;

class RunScheduledReports extends Command
{
    protected $signature = 'nexora:run-scheduled-reports';

    protected $description = 'Build and email every report schedule that is due';

    public function handle(): int
    {
        $count = 0;

        ReportSchedule::due()->chunkById(50, function ($schedules) use (&$count) {
            foreach ($schedules as $schedule) {
                DeliverScheduledReport::dispatch($schedule);
                $count++;
            }
        });

        $this->info("Queued {$count} scheduled reports.");

        return self::SUCCESS;
    }
}
