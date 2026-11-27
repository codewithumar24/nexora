<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountCreatedByAdmin extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $temporaryPassword,
        public string $createdBy,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.admin_created_subject', ['app' => config('nexora.brand.name')]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.admin_created_body', ['admin' => $this->createdBy]))
            ->line(__('mail.admin_created_email', ['email' => $notifiable->email]))
            ->line(__('mail.admin_created_password', ['password' => $this->temporaryPassword]))
            ->action(__('mail.admin_created_cta'), route('login'))
            ->line(__('mail.admin_created_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => __('mail.admin_created_subject', ['app' => config('nexora.brand.name')])];
    }
}
