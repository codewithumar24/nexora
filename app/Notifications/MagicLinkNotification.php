<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MagicLinkNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $url,
        public int $minutes,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.magic_subject'))
            ->greeting(__('mail.code_greeting'))
            ->line(__('mail.magic_intro'))
            ->action(__('mail.magic_cta'), $this->url)
            ->line(__('mail.magic_expiry', ['minutes' => $this->minutes]))
            ->line(__('mail.code_ignore'));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => __('mail.magic_subject')];
    }
}
