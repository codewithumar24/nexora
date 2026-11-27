<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'exchange_rate',
        'decimals',
        'is_active',
        'rate_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:6',
            'is_active' => 'boolean',
            'rate_updated_at' => 'datetime',
        ];
    }

    public $timestamps = false;

    public function convert(float $amountUsd): float
    {
        return round($amountUsd * (float) $this->exchange_rate, $this->decimals);
    }

    public function format(float $amount): string
    {
        return $this->symbol.number_format($amount, $this->decimals);
    }
}
