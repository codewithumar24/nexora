<?php

namespace App\Jobs;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCampaignEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(
        public string $email,
        public string $subject,
        public string $body,
        public ?string $locale = null,
    ) {}

    public function handle(): void
    {
        $log = EmailLog::create([
            'to_email' => $this->email,
            'subject'  => $this->subject,
            'mailable' => \App\Mail\CampaignMail::class,
            'status'   => 'queued',
        ]);

        try {
            Mail::to($this->email)->send(new \App\Mail\CampaignMail($this->subject, $this->body, $this->locale));
            $log->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        } catch (\Throwable $e) {
            $log->forceFill(['status' => 'failed', 'error' => substr($e->getMessage(), 0, 250)])->save();
            throw $e;
        }
    }
}
