<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'identifier',
        'channel',
        'purpose',
        'code_hash',
        'attempts',
        'ip_address',
        'consumed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'consumed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->consumed_at && ! $this->isExpired() && $this->attempts < 5;
    }

    public function scopeUsable($query)
    {
        return $query->whereNull('consumed_at')->where('expires_at', '>', now());
    }
}
