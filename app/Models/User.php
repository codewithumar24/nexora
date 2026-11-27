<?php

namespace App\Models;

use App\Support\Concerns\Auditable;
use App\Support\Concerns\HasRoles;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use Auditable, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'uuid', 'first_name', 'last_name', 'email', 'username', 'phone',
        'password', 'password_changed_at', 'must_change_password',
        'avatar_path', 'job_title', 'company', 'country_code', 'city',
        'timezone', 'locale', 'currency', 'bio',
        'two_factor_enabled', 'two_factor_channel', 'two_factor_secret',
        'two_factor_recovery_codes', 'two_factor_confirmed_at',
        'status', 'suspension_reason', 'trial_ends_at',
        'marketing_opt_in', 'notification_preferences', 'meta',
        'referred_by', 'current_organization_id',
        'email_verified_at', 'phone_verified_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'         => 'datetime',
            'phone_verified_at'         => 'datetime',
            'password'                  => 'hashed',
            'password_changed_at'       => 'datetime',
            'must_change_password'      => 'boolean',
            'two_factor_enabled'        => 'boolean',
            'two_factor_secret'         => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at'   => 'datetime',
            'trial_ends_at'             => 'datetime',
            'last_login_at'             => 'datetime',
            'locked_until'              => 'datetime',
            'marketing_opt_in'          => 'boolean',
            'notification_preferences'  => 'array',
            'meta'                      => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            $user->uuid ??= (string) Str::uuid();
            $user->username ??= static::generateUsername($user->first_name, $user->last_name);
        });
    }

    /* -----------------------------------------------------------------
     | Relationships
     | -----------------------------------------------------------------*/

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot(['role_id', 'joined_at'])
            ->withTimestamps();
    }

    public function ownedOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'owner_id');
    }

    public function currentOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'current_organization_id');
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issued_on');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class)->latest();
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function dashboards(): HasMany
    {
        return $this->hasMany(Dashboard::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function exports(): HasMany
    {
        return $this->hasMany(Export::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by');
    }

    /* -----------------------------------------------------------------
     | Accessors
     | -----------------------------------------------------------------*/

    public function getNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getInitialsAttribute(): string
    {
        return Str::upper(Str::substr($this->first_name, 0, 1).Str::substr((string) $this->last_name, 0, 1));
    }

    public function getAvatarUrlAttribute(): string
    {
        return media_url($this->avatar_path, 'assets/img/avatars/placeholder.svg');
    }

    /* -----------------------------------------------------------------
     | State
     | -----------------------------------------------------------------*/

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return in_array($this->status, ['suspended', 'banned'], true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function onTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function hasVerifiedPhone(): bool
    {
        return (bool) $this->phone_verified_at;
    }

    public function usesTwoFactor(): bool
    {
        return $this->two_factor_enabled && $this->two_factor_confirmed_at !== null;
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->whereIn('status', ['trialing', 'active', 'past_due'])
            ->latest()
            ->first();
    }

    public function isSubscribed(): bool
    {
        return $this->activeSubscription() !== null || $this->onTrial();
    }

    /* -----------------------------------------------------------------
     | Scopes & helpers
     | -----------------------------------------------------------------*/

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%");
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    protected static function generateUsername(string $first, ?string $last): string
    {
        $base = Str::slug($first.' '.$last, '.') ?: 'user';
        $candidate = $base;
        $i = 1;

        while (static::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = $base.++$i;
        }

        return $candidate;
    }
}
