<?php

namespace App\Services;

use App\Models\Organization;

/**
 * The in-product assistant. Reads the question, picks the metrics it needs and
 * answers from the customer's own data — no invented figures.
 */
class AssistantService
{
    /** intent => [keywords, metric keys] */
    protected array $intents = [
        'revenue'    => [['revenue', 'sales', 'income', 'turnover', 'money', 'earning'], ['revenue', 'mrr', 'average_order_value']],
        'customers'  => [['customer', 'user', 'account', 'subscriber', 'client'], ['customers', 'new_customers', 'retention_rate']],
        'churn'      => [['churn', 'cancel', 'leave', 'lost', 'retention'], ['churn_rate', 'retention_rate']],
        'conversion' => [['conversion', 'convert', 'funnel', 'signup', 'trial'], ['conversion_rate', 'signups', 'sessions']],
        'forecast'   => [['forecast', 'predict', 'next', 'projection', 'expect', 'outlook'], ['revenue']],
        'marketing'  => [['channel', 'campaign', 'traffic', 'acquisition', 'ad', 'source'], ['sessions', 'signups']],
    ];

    public function __construct(protected MetricService $metrics) {}

    public function answer(Organization $org, string $question, string $range = '30d'): array
    {
        $intent = $this->classify($question);
        $keys = $this->intents[$intent][1];

        if ($intent === 'forecast') {
            return $this->forecastAnswer($org, $range);
        }

        $summaries = collect($keys)->map(fn ($k) => $this->metrics->summary($org, $k, $range))->filter(fn ($s) => $s['value'] > 0);

        if ($summaries->isEmpty()) {
            return [
                'intent' => $intent,
                'answer' => __('assistant.no_data'),
                'figures' => [],
                'followUps' => $this->followUps($intent),
            ];
        }

        $lead = $summaries->first();
        $direction = $lead['change'] >= 0 ? 'up' : 'down';

        $sentences = [sprintf(
            '%s is %s over the last %s, %s %s%% on the period before.',
            $lead['label'], $lead['formatted'], $this->rangeLabel($range), $direction, abs($lead['change'])
        )];

        foreach ($summaries->skip(1) as $s) {
            $sentences[] = sprintf('%s sits at %s (%s%%).', $s['label'], $s['formatted'], $s['change'] > 0 ? '+'.$s['change'] : $s['change']);
        }

        $sentences[] = $lead['improving']
            ? 'The trend is working for you. Check the segment breakdown to see which part is carrying it.'
            : 'Worth a closer look — open the breakdown to find where the drop is concentrated.';

        return [
            'intent'    => $intent,
            'answer'    => implode(' ', $sentences),
            'figures'   => $summaries->values()->all(),
            'followUps' => $this->followUps($intent),
        ];
    }

    protected function forecastAnswer(Organization $org, string $range): array
    {
        $forecast = $this->metrics->forecastSeries($org, 'revenue', 90);

        if ($forecast->isEmpty()) {
            return ['intent' => 'forecast', 'answer' => __('assistant.no_forecast'), 'figures' => [], 'followUps' => $this->followUps('forecast')];
        }

        $total = $forecast->sum('value');
        $last = $forecast->last();

        return [
            'intent'  => 'forecast',
            'answer'  => sprintf(
                'Projected revenue for the next 90 days is %s, ending around %s a day by %s. The model carries a %s to %s band on that final figure.',
                currency_format($total, $org->currency),
                currency_format($last['value'], $org->currency),
                \Illuminate\Support\Carbon::parse($last['date'])->format('j M'),
                currency_format($last['lower'], $org->currency),
                currency_format($last['upper'], $org->currency),
            ),
            'figures'   => $forecast->take(7)->all(),
            'followUps' => $this->followUps('forecast'),
        ];
    }

    protected function classify(string $question): string
    {
        $q = mb_strtolower($question);
        $best = 'revenue';
        $bestScore = 0;

        foreach ($this->intents as $intent => [$keywords, $_]) {
            $score = collect($keywords)->filter(fn ($k) => str_contains($q, $k))->count();
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $intent;
            }
        }

        return $best;
    }

    protected function followUps(string $intent): array
    {
        return match ($intent) {
            'revenue'    => ['Which channel drove the most revenue?', 'How does this compare with last quarter?', 'Show me the 90-day forecast'],
            'customers'  => ['What is my retention rate?', 'Where are new customers coming from?', 'Which region is growing fastest?'],
            'churn'      => ['Which plan has the highest churn?', 'How long do customers stay on average?'],
            'conversion' => ['Where do people drop out of the funnel?', 'What is my trial-to-paid rate?'],
            'forecast'   => ['How confident is that forecast?', 'What happens if conversion drops 10%?'],
            default      => ['How is revenue trending?', 'Show me customer growth', 'What changed this week?'],
        };
    }

    protected function rangeLabel(string $range): string
    {
        return match ($range) {
            '7d' => 'seven days', '30d' => '30 days', '90d' => '90 days', '1y' => 'year', default => 'period',
        };
    }
}
