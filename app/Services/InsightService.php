<?php

namespace App\Services;

use App\Models\Insight;
use App\Models\Metric;
use App\Models\Organization;

/**
 * Turns metric movement into the plain-language briefs shown on the dashboard.
 * The rules here are deliberately explicit — an analyst should be able to read
 * a generated insight and reproduce it by hand.
 */
class InsightService
{
    public function __construct(protected MetricService $metrics) {}

    public function generateFor(Organization $org, string $range = '30d'): array
    {
        $created = [];

        foreach (Metric::all() as $metric) {
            $summary = $this->metrics->summary($org, $metric->key, $range);

            if (abs($summary['change']) < 5) {
                continue; // Not worth a person's attention.
            }

            [$from, $to] = range_to_dates($range);

            $created[] = Insight::updateOrCreate(
                [
                    'organization_id' => $org->id,
                    'metric_id'       => $metric->id,
                    'period_start'    => $from->toDateString(),
                    'period_end'      => $to->toDateString(),
                ],
                [
                    'headline'   => $this->headline($metric, $summary),
                    'body'       => $this->body($metric, $summary, $range),
                    'impact'     => $summary['improving'] ? 'positive' : 'negative',
                    'confidence' => $this->confidence($summary),
                    'evidence'   => [
                        'current'  => $summary['value'],
                        'previous' => $summary['previous'],
                        'change'   => $summary['change'],
                        'range'    => $range,
                    ],
                ],
            );
        }

        return $created;
    }

    protected function headline(Metric $metric, array $summary): string
    {
        $direction = $summary['change'] > 0 ? 'up' : 'down';

        return sprintf('%s is %s %s%% on the previous period', $metric->name, $direction, abs($summary['change']));
    }

    protected function body(Metric $metric, array $summary, string $range): string
    {
        $verdict = $summary['improving']
            ? 'That is movement in the right direction — worth understanding so you can repeat it.'
            : 'That is movement against you. Look at the segment breakdown before this compounds.';

        return sprintf(
            '%s came in at %s over the last %s, against %s in the period before. %s',
            $metric->name,
            $metric->display($summary['value']),
            $this->rangeLabel($range),
            $metric->display($summary['previous']),
            $verdict,
        );
    }

    /** Bigger, cleaner moves read as more reliable. */
    protected function confidence(array $summary): int
    {
        $magnitude = min(abs($summary['change']), 60);

        return (int) min(96, 62 + round($magnitude / 2));
    }

    protected function rangeLabel(string $range): string
    {
        return match ($range) {
            '7d'  => 'seven days',
            '30d' => '30 days',
            '90d' => 'quarter',
            '1y'  => 'year',
            default => 'period',
        };
    }
}
