<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeamInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public \App\Models\Invitation $invitation,
        public string $token,
        public \App\Models\Organization $organization,
        public \App\Models\User $inviter,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url()->temporarySignedRoute('register', $this->invitation->expires_at, [
            'invite' => $this->token,
            'email'  => $this->invitation->email,
        ]);

        return (new MailMessage)
            ->subject(__('mail.invite_subject', ['org' => $this->organization->name]))
            ->greeting(__('mail.invite_greeting'))
            ->line(__('mail.invite_body', ['inviter' => $this->inviter->name, 'org' => $this->organization->name]))
            ->when($this->invitation->message, fn ($m) => $m->line('"'.$this->invitation->message.'"'))
            ->action(__('mail.invite_cta'), $url)
            ->line(__('mail.invite_expiry', ['date' => $this->invitation->expires_at->toFormattedDateString()]));
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => __('mail.invite_subject', ['org' => $this->organization->name])];
    }
}
