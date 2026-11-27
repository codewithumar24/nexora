<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.welcome_subject', ['app' => config('nexora.brand.name')]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.welcome_intro'))
            ->line(__('mail.welcome_trial', ['days' => config('nexora.billing.trial_days')]))
            ->action(__('mail.welcome_cta'), route('account.dashboard'))
            ->line(__('mail.welcome_help', ['email' => config('nexora.brand.support')]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.welcome_subject', ['app' => config('nexora.brand.name')]),
            'body'  => __('mail.welcome_intro'),
            'url'   => route('account.dashboard'),
            'icon'  => 'sparkles',
        ];
    }
}
