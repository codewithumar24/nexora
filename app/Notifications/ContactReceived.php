<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public \App\Models\ContactMessage $message) {}


    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New enquiry: '.$this->message->subject)
            ->line($this->message->name.' ('.$this->message->email.') got in touch.')
            ->line('Interest: '.($this->message->interest ?? 'not specified'))
            ->line($this->message->message)
            ->action('Open in the admin console', route('admin.support.messages.show', $this->message));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->message->subject];
    }
}
