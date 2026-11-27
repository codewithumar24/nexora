<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

/**
 * Assembles the numbers behind a report, renders it and stores the file for
 * download or scheduled delivery.
 */
class ReportService
{
    public function __construct(
        protected MetricService $metrics,
        protected InsightService $insights,
    ) {}

    public function generate(Report $report): Report
    {
        $report->forceFill(['status' => 'generating'])->save();

        try {
            $data = $this->collect($report->organization, $report->type, $report->range);
            $html = View::make('reports.'.$this->template($report->type), $data + ['report' => $report])->render();

            $path = sprintf('reports/%s/%s.html', $report->organization_id, $report->uuid);
            Storage::disk('exports')->put($path, $html);

            $report->forceFill([
                'status'       => 'ready',
                'file_path'    => $path,
                'file_size'    => strlen($html),
                'generated_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            $report->forceFill(['status' => 'failed', 'error_message' => $e->getMessage()])->save();
        }

        return $report->fresh();
    }

    public function collect(Organization $org, string $type, string $range): array
    {
        [$from, $to] = range_to_dates($range);

        $keys = match ($type) {
            'revenue'  => ['revenue', 'mrr', 'average_order_value', 'refund_rate'],
            'cohort'   => ['customers', 'retention_rate', 'churn_rate', 'lifetime_value'],
            'funnel'   => ['sessions', 'signups', 'conversion_rate', 'customers'],
            default    => ['revenue', 'customers', 'conversion_rate', 'retention_rate'],
        };

        return [
            'organization' => $org,
            'range'        => $range,
            'from'         => $from,
            'to'           => $to,
            'kpis'         => $this->metrics->kpis($org, $keys, $range),
            'series'       => $this->metrics->multiSeries($org, array_slice($keys, 0, 2), $range),
            'breakdown'    => $this->metrics->breakdown($org, $keys[0], $range),
            'insights'     => $org->insights()->visible()->limit(5)->get(),
            'generatedAt'  => now(),
        ];
    }

    protected function template(string $type): string
    {
        return in_array($type, ['revenue', 'cohort', 'funnel'], true) ? $type : 'summary';
    }
}
