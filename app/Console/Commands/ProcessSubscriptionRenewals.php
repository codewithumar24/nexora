<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Notifications\TrialEndingSoon;
use App\Notifications\SubscriptionRenewing;
use App\Services\BillingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessSubscriptionRenewals extends Command
{
    protected $signature = 'nexora:process-renewals';

    protected $description = 'Renew due subscriptions, warn about upcoming charges and close expired trials';

    public function handle(BillingService $billing): int
    {
        $renewed = $warned = $expired = 0;

        // 1. Renew anything whose period has run out.
        Subscription::where('status', 'active')
            ->where('cancel_at_period_end', false)
            ->where('current_period_end', '<=', now())
            ->chunkById(50, function ($subscriptions) use ($billing, &$renewed) {
                foreach ($subscriptions as $subscription) {
                    try {
                        $billing->renew($subscription);
                        $renewed++;
                    } catch (\Throwable $e) {
                        Log::channel('billing')->error('Renewal failed', [
                            'subscription' => $subscription->uuid, 'error' => $e->getMessage(),
                        ]);
                        $subscription->forceFill(['status' => 'past_due'])->save();
                    }
                }
            });

        // 2. Warn three days ahead of a charge.
        Subscription::renewingWithin(3)->with('user', 'plan')->get()
            ->each(function ($subscription) use (&$warned) {
                $subscription->user->notify(new SubscriptionRenewing($subscription));
                $warned++;
            });

        // 3. Nudge trials that are about to end.
        Subscription::expiringTrials(3)->with('user', 'plan')->get()
            ->each(fn ($s) => $s->user->notify(new TrialEndingSoon($s)));

        // 4. Close out trials that already ended.
        $expired = Subscription::where('status', 'trialing')
            ->where('trial_ends_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Renewed {$renewed}, warned {$warned}, expired {$expired} trials.");

        return self::SUCCESS;
    }
}
