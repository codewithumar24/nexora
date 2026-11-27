<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Forecast extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'metric_id',
        'forecast_for',
        'predicted_value',
        'lower_bound',
        'upper_bound',
        'confidence',
        'model_version',
    ];

    protected function casts(): array
    {
        return [
            'forecast_for' => 'date',
            'predicted_value' => 'decimal:4',
            'lower_bound' => 'decimal:4',
            'upper_bound' => 'decimal:4',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function metric(): BelongsTo
    {
        return $this->belongsTo(Metric::class);
    }
}
