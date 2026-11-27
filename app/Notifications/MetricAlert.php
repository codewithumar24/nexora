<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MetricAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public \App\Models\Alert $alert,
        public \App\Models\AlertRule $rule,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.alert_subject', ['name' => $this->alert->title]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line($this->alert->body)
            ->action(__('mail.alert_cta'), route('account.alerts.index'))
            ->line(__('mail.alert_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'    => $this->alert->title,
            'body'     => $this->alert->body,
            'url'      => route('account.alerts.index'),
            'severity' => $this->alert->severity,
            'icon'     => 'alert',
        ];
    }
}
