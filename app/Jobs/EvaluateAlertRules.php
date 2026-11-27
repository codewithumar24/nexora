<?php

namespace App\Jobs;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Notifications\MetricAlert;
use App\Services\MetricService;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EvaluateAlertRules implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MetricService $metrics, SmsService $sms): void
    {
        AlertRule::with('metric', 'organization', 'user')
            ->where('is_active', true)
            ->chunkById(100, function ($rules) use ($metrics, $sms) {
                foreach ($rules as $rule) {
                    $summary = $metrics->summary($rule->organization, $rule->metric->key, $rule->window);
                    $observed = $rule->operator === 'change_pct' ? $summary['change'] : $summary['value'];

                    if (! $rule->isBreachedBy((float) $observed)) {
                        continue;
                    }

                    // One alert per rule per day keeps inboxes usable.
                    if ($rule->last_triggered_at?->isToday()) {
                        continue;
                    }

                    $alert = Alert::create([
                        'organization_id' => $rule->organization_id,
                        'alert_rule_id'   => $rule->id,
                        'title'           => $rule->name,
                        'body'            => $this->describe($rule, $summary, $observed),
                        'category'        => 'metric',
                        'severity'        => $this->severity($rule, (float) $observed),
                        'observed_value'  => $observed,
                    ]);

                    $rule->forceFill(['last_triggered_at' => now()])->save();

                    $channels = $rule->channels ?? ['email'];

                    if (in_array('email', $channels, true) || in_array('in_app', $channels, true)) {
                        $rule->user->notify(new MetricAlert($alert, $rule));
                    }

                    if (in_array('sms', $channels, true) && $rule->user->phone) {
                        $sms->send($rule->user->phone, "{$rule->name}: {$alert->body}", 'metric_alert', $rule->user);
                    }
                }
            });
    }

    protected function describe(AlertRule $rule, array $summary, float $observed): string
    {
        $comparison = match ($rule->operator) {
            'gt' => 'above',
            'lt' => 'below',
            default => 'moved more than',
        };

        return sprintf(
            '%s is %s at %s, %s your threshold of %s over the last %s.',
            $rule->metric->name,
            $summary['formatted'],
            $rule->metric->display($observed),
            $comparison,
            $rule->metric->display((float) $rule->threshold),
            $rule->window,
        );
    }

    protected function severity(AlertRule $rule, float $observed): string
    {
        $overshoot = abs($observed - (float) $rule->threshold) / max(abs((float) $rule->threshold), 1);

        return match (true) {
            $overshoot > 0.5 => 'critical',
            $overshoot > 0.2 => 'warning',
            default          => 'info',
        };
    }
}
