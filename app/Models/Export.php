<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Export extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid', 'user_id', 'resource', 'format', 'status', 'filters',
        'row_count', 'file_path', 'file_size', 'error_message', 'completed_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array', 'completed_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $e) {
            $e->uuid ??= (string) Str::uuid();
            $e->expires_at ??= now()->addDays(config('nexora.exports.retention_days', 7));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDownloadable(): bool
    {
        return $this->status === 'ready' && $this->file_path && $this->expires_at->isFuture();
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
