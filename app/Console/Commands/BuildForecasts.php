<?php

namespace App\Console\Commands;

use App\Models\Forecast;
use App\Models\Metric;
use App\Models\MetricValue;
use App\Models\Organization;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Projects the next N days for each headline metric using a trend line plus a
 * weekday seasonality factor derived from the last 12 weeks of history.
 */
class BuildForecasts extends Command
{
    protected $signature = 'nexora:build-forecasts {--days=90}';

    protected $description = 'Refresh the forward projection for every workspace';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $metrics = Metric::whereIn('key', ['revenue', 'customers', 'orders', 'sessions'])->get();
        $written = 0;

        Organization::chunkById(25, function ($organizations) use ($metrics, $days, &$written) {
            foreach ($organizations as $org) {
                foreach ($metrics as $metric) {
                    $written += $this->forecast($org, $metric, $days);
                }
            }
        });

        $this->info("Wrote {$written} forecast points.");

        return self::SUCCESS;
    }

    protected function forecast(Organization $org, Metric $metric, int $days): int
    {
        $history = MetricValue::forOrganization($org->id)
            ->where('metric_id', $metric->id)
            ->unsegmented()
            ->where('recorded_on', '>=', now()->subDays(84))
            ->orderBy('recorded_on')
            ->get(['recorded_on', 'value']);

        if ($history->count() < 21) {
            return 0;
        }

        [$slope, $intercept] = $this->linearFit($history);
        $seasonality = $this->weekdayFactors($history);
        $residual = $this->residualSpread($history, $slope, $intercept);
        $n = $history->count();
        $written = 0;

        for ($i = 1; $i <= $days; $i++) {
            $date = Carbon::today()->addDays($i);
            $base = $intercept + $slope * ($n + $i);
            $predicted = max(0, $base * ($seasonality[$date->dayOfWeek] ?? 1.0));

            // Uncertainty widens the further out we look.
            $band = $residual * sqrt($i / 7 + 1);

            Forecast::updateOrCreate(
                ['organization_id' => $org->id, 'metric_id' => $metric->id, 'forecast_for' => $date->toDateString()],
                [
                    'predicted_value' => round($predicted, 4),
                    'lower_bound'     => round(max(0, $predicted - $band), 4),
                    'upper_bound'     => round($predicted + $band, 4),
                    'confidence'      => max(55, 92 - (int) floor($i / 10)),
                ],
            );

            $written++;
        }

        return $written;
    }

    /** Ordinary least squares over the index of each observation. */
    protected function linearFit($history): array
    {
        $n = $history->count();
        $sumX = $sumY = $sumXY = $sumXX = 0;

        foreach ($history->values() as $i => $row) {
            $x = $i + 1;
            $y = (float) $row->value;
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumXX += $x * $x;
        }

        $denominator = ($n * $sumXX) - ($sumX ** 2);

        if ($denominator == 0.0) {
            return [0.0, $sumY / max($n, 1)];
        }

        $slope = (($n * $sumXY) - ($sumX * $sumY)) / $denominator;
        $intercept = ($sumY - $slope * $sumX) / $n;

        return [$slope, $intercept];
    }

    /** Mean value per weekday, expressed relative to the overall mean. */
    protected function weekdayFactors($history): array
    {
        $overall = $history->avg('value') ?: 1;

        return $history
            ->groupBy(fn ($row) => $row->recorded_on->dayOfWeek)
            ->map(fn ($group) => round(($group->avg('value') ?: $overall) / $overall, 4))
            ->all();
    }

    protected function residualSpread($history, float $slope, float $intercept): float
    {
        $squares = 0;

        foreach ($history->values() as $i => $row) {
            $squares += (((float) $row->value) - ($intercept + $slope * ($i + 1))) ** 2;
        }

        return sqrt($squares / max($history->count() - 2, 1));
    }
}
