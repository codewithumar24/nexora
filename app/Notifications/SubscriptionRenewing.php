<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionRenewing extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public \App\Models\Subscription $subscription) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.renewal_subject', ['plan' => $this->subscription->plan->name]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.renewal_body', [
                'plan'   => $this->subscription->plan->name,
                'amount' => currency_format((float) $this->subscription->amount, $this->subscription->currency),
                'date'   => $this->subscription->current_period_end?->toFormattedDateString(),
            ]))
            ->action(__('mail.renewal_cta'), route('account.billing.index'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.renewal_subject', ['plan' => $this->subscription->plan->name]),
            'url'   => route('account.billing.index'),
            'icon'  => 'refresh',
        ];
    }
}
