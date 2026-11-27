<?php

namespace App\Jobs;

use App\Models\Report;
use App\Models\ReportSchedule;
use App\Notifications\ScheduledReportDelivered;
use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class DeliverScheduledReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public ReportSchedule $schedule) {}

    public function handle(ReportService $reports): void
    {
        $report = Report::create([
            'organization_id' => $this->schedule->organization_id,
            'user_id'         => $this->schedule->user_id,
            'name'            => $this->schedule->name.' — '.now()->format('j M Y'),
            'type'            => $this->schedule->report_type,
            'range'           => $this->rangeFor($this->schedule->frequency),
            'format'          => $this->schedule->format,
            'status'          => 'queued',
        ]);

        $report = $reports->generate($report);

        foreach ($this->schedule->recipients as $email) {
            Notification::route('mail', $email)->notify(new ScheduledReportDelivered($report, $this->schedule));
        }

        $this->schedule->forceFill([
            'last_sent_at' => now(),
            'next_run_at'  => $this->schedule->computeNextRun(),
        ])->save();
    }

    protected function rangeFor(string $frequency): string
    {
        return match ($frequency) {
            'daily'     => '7d',
            'weekly'    => '7d',
            'monthly'   => '30d',
            'quarterly' => '90d',
            default     => '30d',
        };
    }
}
