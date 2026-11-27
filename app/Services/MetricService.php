<?php

namespace App\Services;

use App\Models\Forecast;
use App\Models\Metric;
use App\Models\MetricValue;
use App\Models\Organization;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Reads the metric_values fact table and shapes it for KPI tiles, charts and
 * report generation. Every number the dashboard shows comes through here.
 */
class MetricService
{
    /** Headline value for a metric over a range, with period-over-period movement. */
    public function summary(Organization $org, string $metricKey, string $range = '30d'): array
    {
        [$from, $to] = range_to_dates($range);
        $metric = $this->metric($metricKey);

        if (! $metric) {
            return ['value' => 0, 'previous' => 0, 'change' => 0, 'trend' => 'flat', 'formatted' => '—'];
        }

        $length = $from->diffInDays($to) + 1;
        $prevTo = $from->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($length - 1);

        $current = $this->aggregate($org, $metric, $from, $to);
        $previous = $this->aggregate($org, $metric, $prevFrom, $prevTo);
        $change = percent_change($current, $previous);

        $improving = $metric->higher_is_better ? $change >= 0 : $change <= 0;

        return [
            'key'       => $metric->key,
            'label'     => $metric->name,
            'value'     => $current,
            'previous'  => $previous,
            'change'    => $change,
            'trend'     => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'),
            'improving' => $improving,
            'unit'      => $metric->unit,
            'formatted' => $metric->display($current, $org->currency),
            'sparkline' => $this->series($org, $metricKey, $range)->pluck('value')->all(),
        ];
    }

    /** Day-by-day series ready to hand to a chart. */
    public function series(Organization $org, string $metricKey, string $range = '30d', ?string $segment = null): Collection
    {
        [$from, $to] = range_to_dates($range);
        $metric = $this->metric($metricKey);

        if (! $metric) {
            return collect();
        }

        $rows = MetricValue::forOrganization($org->id)
            ->where('metric_id', $metric->id)
            ->when($segment, fn ($q) => $q->where('segment', $segment), fn ($q) => $q->unsegmented())
            ->between($from, $to)
            ->orderBy('recorded_on')
            ->get(['recorded_on', 'value'])
            ->keyBy(fn ($row) => $row->recorded_on->toDateString());

        // Fill gaps so the chart never draws a broken line.
        return collect(Carbon::parse($from)->daysUntil($to)->toArray())
            ->map(fn (Carbon $day) => [
                'date'  => $day->toDateString(),
                'label' => $day->translatedFormat('j M'),
                'value' => (float) ($rows[$day->toDateString()]->value ?? 0),
            ]);
    }

    /** Several series at once — how the analytics tabs are built. */
    public function multiSeries(Organization $org, array $metricKeys, string $range = '30d'): array
    {
        return collect($metricKeys)
            ->mapWithKeys(fn ($key) => [$key => $this->series($org, $key, $range)])
            ->all();
    }

    /** Break a metric down by its stored segments (channel, region, product). */
    public function breakdown(Organization $org, string $metricKey, string $range = '30d', int $limit = 6): Collection
    {
        [$from, $to] = range_to_dates($range);
        $metric = $this->metric($metricKey);

        if (! $metric) {
            return collect();
        }

        return MetricValue::forOrganization($org->id)
            ->where('metric_id', $metric->id)
            ->whereNotNull('segment')
            ->between($from, $to)
            ->selectRaw('segment, SUM(value) as total')
            ->groupBy('segment')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['label' => $row->segment, 'value' => (float) $row->total]);
    }

    /** A whole KPI row in one call. */
    public function kpis(Organization $org, array $keys, string $range = '30d'): array
    {
        return collect($keys)->map(fn ($key) => $this->summary($org, $key, $range))->all();
    }

    public function forecastSeries(Organization $org, string $metricKey, int $days = 90): Collection
    {
        $metric = $this->metric($metricKey);

        if (! $metric) {
            return collect();
        }

        return Forecast::where('organization_id', $org->id)
            ->where('metric_id', $metric->id)
            ->whereBetween('forecast_for', [now()->toDateString(), now()->addDays($days)->toDateString()])
            ->orderBy('forecast_for')
            ->get()
            ->map(fn ($f) => [
                'date'  => $f->forecast_for->toDateString(),
                'label' => $f->forecast_for->translatedFormat('j M'),
                'value' => (float) $f->predicted_value,
                'lower' => (float) $f->lower_bound,
                'upper' => (float) $f->upper_bound,
            ]);
    }

    public function record(Organization $org, string $metricKey, Carbon|string $date, float $value, ?string $segment = null): MetricValue
    {
        $metric = $this->metric($metricKey);
        $date = Carbon::parse($date)->toDateString();

        $previous = MetricValue::forOrganization($org->id)
            ->where('metric_id', $metric->id)
            ->where('segment', $segment)
            ->where('recorded_on', '<', $date)
            ->orderByDesc('recorded_on')
            ->value('value');

        return MetricValue::updateOrCreate(
            ['organization_id' => $org->id, 'metric_id' => $metric->id, 'recorded_on' => $date, 'segment' => $segment],
            ['value' => $value, 'previous_value' => $previous],
        );
    }

    protected function aggregate(Organization $org, Metric $metric, Carbon $from, Carbon $to): float
    {
        $query = MetricValue::forOrganization($org->id)
            ->where('metric_id', $metric->id)
            ->unsegmented()
            ->between($from, $to);

        return (float) match ($metric->aggregation) {
            'avg'  => $query->avg('value'),
            'max'  => $query->max('value'),
            'last' => $query->orderByDesc('recorded_on')->value('value'),
            default => $query->sum('value'),
        };
    }

    protected function metric(string $key): ?Metric
    {
        return Cache::remember("nexora.metric.{$key}", now()->addHour(), fn () => Metric::where('key', $key)->first());
    }
}
