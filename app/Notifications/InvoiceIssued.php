<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public \App\Models\Invoice $invoice) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.invoice_subject', ['number' => $this->invoice->number]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.invoice_body', [
                'amount' => currency_format((float) $this->invoice->total, $this->invoice->currency),
                'due'    => $this->invoice->due_on?->toFormattedDateString(),
            ]))
            ->action(__('mail.invoice_cta'), route('account.billing.invoice', $this->invoice))
            ->line(__('mail.invoice_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.invoice_subject', ['number' => $this->invoice->number]),
            'body'  => currency_format((float) $this->invoice->total, $this->invoice->currency),
            'url'   => route('account.billing.invoice', $this->invoice),
            'icon'  => 'receipt',
        ];
    }
}
