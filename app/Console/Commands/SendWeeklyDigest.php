<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\WeeklyDigest;
use App\Services\MetricService;
use Illuminate\Console\Command;

class SendWeeklyDigest extends Command
{
    protected $signature = 'nexora:weekly-digest {--user= : Send to one user only}';

    protected $description = 'Email each subscribed customer their week in numbers';

    public function handle(MetricService $metrics): int
    {
        $sent = 0;

        User::query()
            ->where('status', 'active')
            ->whereNotNull('current_organization_id')
            ->when($this->option('user'), fn ($q, $id) => $q->whereKey($id))
            ->with('currentOrganization')
            ->chunkById(100, function ($users) use ($metrics, &$sent) {
                foreach ($users as $user) {
                    if (($user->notification_preferences['weekly_digest'] ?? true) === false) {
                        continue;
                    }

                    $org = $user->currentOrganization;

                    if (! $org) {
                        continue;
                    }

                    $user->notify(new WeeklyDigest(
                        $org,
                        $metrics->kpis($org, ['revenue', 'customers', 'conversion_rate', 'churn_rate'], '7d'),
                        $org->insights()->visible()->limit(3)->get(),
                    ));

                    $sent++;
                }
            });

        $this->info("Sent {$sent} weekly digests.");

        return self::SUCCESS;
    }
}
