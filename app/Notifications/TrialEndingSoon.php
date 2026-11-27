<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialEndingSoon extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public \App\Models\Subscription $subscription) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $days = max(0, (int) now()->diffInDays($this->subscription->trial_ends_at, false));

        return (new MailMessage)
            ->subject(__('mail.trial_subject', ['days' => $days]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.trial_body', ['days' => $days, 'plan' => $this->subscription->plan->name]))
            ->action(__('mail.trial_cta'), route('account.billing.plans'))
            ->line(__('mail.trial_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.trial_subject', ['days' => max(0, (int) now()->diffInDays($this->subscription->trial_ends_at, false))]),
            'url'   => route('account.billing.plans'),
            'icon'  => 'clock',
        ];
    }
}
