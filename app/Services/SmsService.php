<?php

namespace App\Services;

use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin outbound SMS gateway. Writes every message to sms_logs whatever the
 * driver, so the admin console can show delivery history in every environment.
 */
class SmsService
{
    public function send(string $to, string $body, ?string $purpose = null, ?User $user = null): SmsLog
    {
        $log = SmsLog::create([
            'user_id'   => $user?->id,
            'to_number' => $to,
            'body'      => $body,
            'purpose'   => $purpose,
            'status'    => 'queued',
        ]);

        try {
            $reference = match (config('services.twilio.driver', 'log')) {
                'twilio' => $this->sendViaTwilio($to, $body),
                default  => $this->sendViaLog($to, $body),
            };

            $log->forceFill([
                'status'             => 'sent',
                'provider_reference' => $reference,
                'sent_at'            => now(),
            ])->save();
        } catch (\Throwable $e) {
            $log->forceFill(['status' => 'failed', 'error' => $e->getMessage()])->save();
            Log::channel('security')->error('SMS delivery failed', ['to' => $to, 'error' => $e->getMessage()]);
        }

        return $log;
    }

    protected function sendViaTwilio(string $to, string $body): string
    {
        $sid = config('services.twilio.sid');

        $response = Http::withBasicAuth($sid, config('services.twilio.token'))
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To'   => $to,
                'From' => config('services.twilio.from'),
                'Body' => $body,
            ])
            ->throw();

        return $response->json('sid', '');
    }

    protected function sendViaLog(string $to, string $body): string
    {
        Log::channel('security')->info("SMS to {$to}: {$body}");

        return 'log-'.uniqid();
    }
}
