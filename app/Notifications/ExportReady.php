<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExportReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public \App\Models\Export $export) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.export_subject', ['resource' => $this->export->resource]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.export_body', [
                'rows'     => number_format($this->export->row_count),
                'resource' => str_replace('_', ' ', $this->export->resource),
            ]))
            ->action(__('mail.export_cta'), route('admin.exports.download', $this->export))
            ->line(__('mail.export_expiry', ['date' => $this->export->expires_at->toFormattedDateString()]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.export_subject', ['resource' => $this->export->resource]),
            'url'   => route('admin.exports.index'),
            'icon'  => 'download',
        ];
    }
}
