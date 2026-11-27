<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReportReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public \App\Models\Report $report) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.report_subject', ['name' => $this->report->name]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.report_body', ['name' => $this->report->name]))
            ->action(__('mail.report_cta'), route('account.reports.show', $this->report));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.report_subject', ['name' => $this->report->name]),
            'url'   => route('account.reports.show', $this->report),
            'icon'  => 'document',
        ];
    }
}
