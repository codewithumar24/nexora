<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceOverdue extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public \App\Models\Invoice $invoice,
        public int $daysLate,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.overdue_subject', ['number' => $this->invoice->number]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.overdue_body', [
                'number' => $this->invoice->number,
                'days'   => $this->daysLate,
                'amount' => currency_format($this->invoice->balanceDue(), $this->invoice->currency),
            ]))
            ->action(__('mail.overdue_cta'), route('account.billing.index'))
            ->line(__('mail.overdue_footer', ['email' => config('nexora.brand.support')]));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.overdue_subject', ['number' => $this->invoice->number]),
            'body'  => __('mail.overdue_short', ['days' => $this->daysLate]),
            'url'   => route('account.billing.index'),
            'icon'  => 'alert',
        ];
    }
}
