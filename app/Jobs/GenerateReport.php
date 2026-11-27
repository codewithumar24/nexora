<?php

namespace App\Jobs;

use App\Models\Report;
use App\Notifications\ReportReady;
use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 900;

    public function __construct(public Report $report) {}

    public function handle(ReportService $reports): void
    {
        $report = $reports->generate($this->report);

        if ($report->status === 'ready') {
            $report->user->notify(new ReportReady($report));
        }
    }
}
