<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ?string $ip = null) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.password_changed_subject'))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.password_changed_body', ['ip' => $this->ip ?? __('mail.unknown_location')]))
            ->action(__('mail.review_security'), route('account.security.index'))
            ->line(__('mail.password_changed_warning'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.password_changed_subject'),
            'body'  => __('mail.password_changed_body', ['ip' => $this->ip ?? '']),
            'url'   => route('account.security.index'),
            'icon'  => 'shield',
        ];
    }
}
