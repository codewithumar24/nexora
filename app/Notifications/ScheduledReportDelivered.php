<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ScheduledReportDelivered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public \App\Models\Report $report,
        public \App\Models\ReportSchedule $schedule,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.scheduled_report_subject', ['name' => $this->schedule->name]))
            ->greeting(__('mail.scheduled_report_greeting'))
            ->line(__('mail.scheduled_report_body', [
                'name'      => $this->schedule->name,
                'frequency' => __('mail.frequency_'.$this->schedule->frequency),
            ]))
            ->action(__('mail.report_cta'), route('account.reports.show', $this->report))
            ->line(__('mail.scheduled_report_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->schedule->name];
    }
}
