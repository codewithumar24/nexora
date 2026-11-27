<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'user_id', 'organization_id', 'plan_id', 'interval', 'status',
        'amount', 'currency', 'seats', 'trial_ends_at', 'current_period_start',
        'current_period_end', 'cancelled_at', 'ends_at', 'cancel_at_period_end',
        'cancellation_reason', 'stripe_subscription_id',
    ];

    protected function casts(): array
    {
        return [
            'amount'               => 'decimal:2',
            'trial_ends_at'        => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end'   => 'datetime',
            'cancelled_at'         => 'datetime',
            'ends_at'              => 'datetime',
            'cancel_at_period_end' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->uuid ??= (string) Str::uuid());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function onTrial(): bool
    {
        return $this->status === 'trialing' && $this->trial_ends_at?->isFuture();
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['trialing', 'active'], true)
            && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function daysUntilRenewal(): ?int
    {
        return $this->current_period_end
            ? max(0, (int) now()->diffInDays($this->current_period_end, false))
            : null;
    }

    public function scopeRenewingWithin($query, int $days)
    {
        return $query->where('status', 'active')
            ->whereBetween('current_period_end', [now(), now()->addDays($days)]);
    }

    public function scopeExpiringTrials($query, int $days = 3)
    {
        return $query->where('status', 'trialing')
            ->whereBetween('trial_ends_at', [now(), now()->addDays($days)]);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
