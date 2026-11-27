<?php

namespace App\Jobs;

use App\Models\DataSource;
use App\Services\MetricService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Pulls the latest rows from a connected source and folds them into the metric
 * fact table. The transport is stubbed per integration type; the write path is
 * real and shared.
 */
class SyncDataSource implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(public DataSource $source) {}

    public function handle(MetricService $metrics): void
    {
        $this->source->forceFill(['status' => 'syncing'])->save();

        try {
            $rows = $this->fetchRows();

            foreach ($rows as $row) {
                $metrics->record(
                    $this->source->organization,
                    $row['metric'],
                    $row['date'],
                    $row['value'],
                    $row['segment'] ?? null,
                );
            }

            $this->source->forceFill([
                'status'         => 'connected',
                'last_synced_at' => now(),
                'rows_synced'    => $this->source->rows_synced + count($rows),
                'last_error'     => null,
            ])->save();
        } catch (\Throwable $e) {
            $this->source->forceFill([
                'status'     => 'error',
                'last_error' => substr($e->getMessage(), 0, 250),
            ])->save();

            throw $e;
        }
    }

    /**
     * Each integration type maps its own payload onto Nexora metric keys.
     * Swap the body of a branch for a real API client when you wire the
     * provider up; nothing downstream changes.
     */
    protected function fetchRows(): array
    {
        return match ($this->source->type) {
            'stripe'    => $this->mapPayments(),
            'shopify'   => $this->mapOrders(),
            'hubspot', 'salesforce' => $this->mapPipeline(),
            default     => $this->mapGeneric(),
        };
    }

    protected function mapPayments(): array
    {
        return [];
    }

    protected function mapOrders(): array
    {
        return [];
    }

    protected function mapPipeline(): array
    {
        return [];
    }

    protected function mapGeneric(): array
    {
        return [];
    }
}
