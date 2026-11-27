<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDeviceSignIn extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $device,
        public ?string $ip = null,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.new_device_subject'))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.new_device_body', ['device' => $this->device, 'ip' => $this->ip ?? '—']))
            ->action(__('mail.review_security'), route('account.security.index'))
            ->line(__('mail.new_device_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.new_device_subject'),
            'body'  => $this->device,
            'url'   => route('account.security.index'),
            'icon'  => 'device',
        ];
    }
}
