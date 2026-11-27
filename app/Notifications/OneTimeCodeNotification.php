<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OneTimeCodeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $code,
        public string $purpose,
        public int $minutes,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reason = match ($this->purpose) {
            'login'      => __('mail.code_reason_login'),
            'two_factor' => __('mail.code_reason_two_factor'),
            'signup'     => __('mail.code_reason_signup'),
            default      => __('mail.code_reason_verify'),
        };

        return (new MailMessage)
            ->subject(__('mail.code_subject', ['code' => $this->code]))
            ->greeting(__('mail.code_greeting'))
            ->line($reason)
            ->line('**'.$this->code.'**')
            ->line(__('mail.code_expiry', ['minutes' => $this->minutes]))
            ->line(__('mail.code_ignore'));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => __('mail.code_subject', ['code' => '••••••']), 'body' => $this->purpose];
    }
}
