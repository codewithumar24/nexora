<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class FeatureFlag extends Model
{
    use HasFactory;

    protected $fillable = [
        'key', 'name', 'description', 'is_enabled', 'rollout_percentage',
        'enabled_for_roles', 'enabled_for_plans', 'environment',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled'        => 'boolean',
            'enabled_for_roles' => 'array',
            'enabled_for_plans' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('nexora.flags'));
        static::deleted(fn () => Cache::forget('nexora.flags'));
    }

    public static function cached()
    {
        return Cache::rememberForever('nexora.flags', fn () => static::all()->keyBy('key'));
    }

    /** Resolve a flag for a specific user, honouring role, plan and percentage rollout. */
    public function isEnabledFor(?User $user = null): bool
    {
        if (! $this->is_enabled) {
            return false;
        }

        if ($this->environment !== 'all' && $this->environment !== app()->environment()) {
            return false;
        }

        if ($user && $this->enabled_for_roles) {
            if (! $user->hasAnyRole($this->enabled_for_roles)) {
                return false;
            }
        }

        if ($user && $this->enabled_for_plans) {
            $plan = $user->activeSubscription()?->plan?->slug;
            if (! $plan || ! in_array($plan, $this->enabled_for_plans, true)) {
                return false;
            }
        }

        if ($this->rollout_percentage >= 100) {
            return true;
        }

        $bucket = $user ? crc32($this->key.$user->id) % 100 : random_int(0, 99);

        return $bucket < $this->rollout_percentage;
    }
}
