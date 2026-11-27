<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DataSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'organization_id', 'integration_id', 'created_by', 'name', 'type',
        'status', 'sync_frequency', 'last_synced_at', 'rows_synced', 'last_error',
        'credentials', 'config',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'credentials'    => 'encrypted:array',
            'config'         => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->uuid ??= (string) Str::uuid());
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isHealthy(): bool
    {
        return $this->status === 'connected' && ! $this->last_error;
    }

    public function isStale(): bool
    {
        return ! $this->last_synced_at || $this->last_synced_at->lt(now()->subHours(
            match ($this->sync_frequency) {
                'realtime' => 1,
                'hourly'   => 3,
                'daily'    => 30,
                default    => 24,
            }
        ));
    }

    public function scopeDueForSync($query)
    {
        return $query->whereIn('status', ['connected', 'error'])
            ->where(fn ($q) => $q->whereNull('last_synced_at')->orWhere('last_synced_at', '<=', now()->subHour()));
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
