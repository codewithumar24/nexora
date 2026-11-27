<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Metric extends Model
{
    use HasFactory;

    protected $fillable = [
        'key', 'name', 'category', 'unit', 'aggregation', 'format',
        'higher_is_better', 'description',
    ];

    protected function casts(): array
    {
        return ['higher_is_better' => 'boolean'];
    }

    public function values(): HasMany
    {
        return $this->hasMany(MetricValue::class);
    }

    public function forecasts(): HasMany
    {
        return $this->hasMany(Forecast::class);
    }

    /** Render a raw number the way this metric should be read. */
    public function display(float $value, string $currency = 'USD'): string
    {
        return match ($this->unit) {
            'currency' => currency_format($value, $currency),
            'percent'  => number_format($value, 2).'%',
            'duration' => gmdate('i:s', (int) $value),
            default    => number_format($value, $value < 100 && fmod($value, 1) !== 0.0 ? 2 : 0),
        };
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
