<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'user_id',
        'name',
        'report_type',
        'frequency',
        'day_of_week',
        'day_of_month',
        'send_at',
        'timezone',
        'recipients',
        'format',
        'is_active',
        'last_sent_at',
        'next_run_at',
    ];

    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'is_active' => 'boolean',
            'last_sent_at' => 'datetime',
            'next_run_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeDue($query)
    {
        return $query->where('is_active', true)->where('next_run_at', '<=', now());
    }

    public function computeNextRun(): \Illuminate\Support\Carbon
    {
        [$hour, $minute] = array_pad(explode(':', $this->send_at), 2, 0);
        $next = now($this->timezone)->setTime((int) $hour, (int) $minute);

        return match ($this->frequency) {
            'daily'     => $next->isFuture() ? $next : $next->addDay(),
            'weekly'    => $next->next($this->day_of_week ?? 1),
            'monthly'   => $next->addMonthNoOverflow()->day(min($this->day_of_month ?? 1, 28)),
            'quarterly' => $next->addMonthsNoOverflow(3)->day(min($this->day_of_month ?? 1, 28)),
            default     => $next->addWeek(),
        };
    }
}
