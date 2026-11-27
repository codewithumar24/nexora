<?php

namespace App\Jobs;

use App\Models\Export;
use App\Notifications\ExportReady;
use App\Services\ExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 600;

    public function __construct(public Export $export) {}

    public function handle(ExportService $exports): void
    {
        $export = $exports->process($this->export);

        if ($export->status === 'ready') {
            $export->user->notify(new ExportReady($export));
        }
    }

    public function failed(\Throwable $e): void
    {
        $this->export->forceFill(['status' => 'failed', 'error_message' => $e->getMessage()])->save();
    }
}
