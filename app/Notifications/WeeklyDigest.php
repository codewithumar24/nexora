<?php

namespace App\Notifications;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WeeklyDigest extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public \App\Models\Organization $organization,
        public array $kpis,
        public \Illuminate\Support\Collection $insights,
    ) {}


    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('mail.digest_subject', ['org' => $this->organization->name]))
            ->greeting(__('mail.hello', ['name' => $notifiable->first_name]))
            ->line(__('mail.digest_intro'));

        foreach ($this->kpis as $kpi) {
            $arrow = $kpi['change'] >= 0 ? '+' : '';
            $message->line("**{$kpi['label']}** — {$kpi['formatted']} ({$arrow}{$kpi['change']}%)");
        }

        foreach ($this->insights as $insight) {
            $message->line('• '.$insight->headline);
        }

        return $message
            ->action(__('mail.digest_cta'), route('account.dashboard'))
            ->line(__('mail.digest_footer'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('mail.digest_subject', ['org' => $this->organization->name]),
            'url'   => route('account.dashboard'),
            'icon'  => 'chart',
        ];
    }
}
