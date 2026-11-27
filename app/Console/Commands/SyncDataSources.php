<?php

namespace App\Console\Commands;

use App\Jobs\SyncDataSource;
use App\Models\DataSource;
use Illuminate\Console\Command;

class SyncDataSources extends Command
{
    protected $signature = 'nexora:sync-sources {--force : Sync every source, not just those that are due}';

    protected $description = 'Pull fresh rows from every connected data source';

    public function handle(): int
    {
        $query = $this->option('force') ? DataSource::query() : DataSource::dueForSync();
        $count = 0;

        $query->chunkById(100, function ($sources) use (&$count) {
            foreach ($sources as $source) {
                SyncDataSource::dispatch($source);
                $count++;
            }
        });

        $this->info("Queued {$count} data source syncs.");

        return self::SUCCESS;
    }
}
