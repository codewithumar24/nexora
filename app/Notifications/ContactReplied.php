<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public \App\Models\ContactMessage $message,
        public string $reply,
        public \App\Models\User $agent,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Re: '.$this->message->subject)
            ->greeting(__('mail.hello', ['name' => $this->message->name]))
            ->line($this->reply)
            ->salutation(__('mail.signoff', ['name' => $this->agent->name, 'app' => config('nexora.brand.name')]));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => 'Re: '.$this->message->subject];
    }
}
