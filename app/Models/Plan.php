<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'headline', 'description', 'monthly_price', 'yearly_price',
        'currency', 'trial_days', 'seat_limit', 'data_source_limit', 'row_limit',
        'report_limit', 'api_calls_limit', 'is_popular', 'is_public', 'is_active',
        'sort_order', 'stripe_monthly_id', 'stripe_yearly_id',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'yearly_price'  => 'decimal:2',
            'is_popular'    => 'boolean',
            'is_public'     => 'boolean',
            'is_active'     => 'boolean',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class)->orderBy('sort_order');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function priceFor(string $interval): float
    {
        return (float) ($interval === 'yearly' ? $this->yearly_price : $this->monthly_price);
    }

    /** Effective monthly cost when billed annually. */
    public function monthlyEquivalent(): float
    {
        return round(((float) $this->yearly_price) / 12, 2);
    }

    public function yearlySavingPercent(): int
    {
        $full = ((float) $this->monthly_price) * 12;

        return $full > 0 ? (int) round((($full - (float) $this->yearly_price) / $full) * 100) : 0;
    }

    public function isFree(): bool
    {
        return (float) $this->monthly_price === 0.0;
    }

    public function scopePublic($query)
    {
        return $query->where('is_public', true)->where('is_active', true)->orderBy('sort_order');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
