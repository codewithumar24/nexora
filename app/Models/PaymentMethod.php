<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'brand',
        'last_four',
        'exp_month',
        'exp_year',
        'holder_name',
        'provider_id',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelAttribute(): string
    {
        return ucfirst((string) $this->brand).' ····'.$this->last_four;
    }

    public function isExpired(): bool
    {
        return $this->exp_year && now()->gt(now()->setDate($this->exp_year, $this->exp_month, 1)->endOfMonth());
    }
}
