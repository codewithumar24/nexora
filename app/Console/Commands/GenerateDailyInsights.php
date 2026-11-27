<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Services\InsightService;
use Illuminate\Console\Command;

class GenerateDailyInsights extends Command
{
    protected $signature = 'nexora:generate-insights {--range=7d}';

    protected $description = 'Write the daily narrative insights shown on each customer dashboard';

    public function handle(InsightService $insights): int
    {
        $range = $this->option('range');
        $total = 0;

        Organization::chunkById(50, function ($organizations) use ($insights, $range, &$total) {
            foreach ($organizations as $org) {
                $total += count($insights->generateFor($org, $range));
            }
        });

        $this->info("Generated {$total} insights across all workspaces.");

        return self::SUCCESS;
    }
}
