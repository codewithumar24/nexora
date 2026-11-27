<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetricValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id', 'metric_id', 'recorded_on', 'value', 'previous_value', 'segment',
    ];

    protected function casts(): array
    {
        return [
            'recorded_on'    => 'date',
            'value'          => 'decimal:4',
            'previous_value' => 'decimal:4',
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

    public function scopeBetween($query, $from, $to)
    {
        return $query->whereBetween('recorded_on', [$from, $to]);
    }

    public function scopeForOrganization($query, int $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeUnsegmented($query)
    {
        return $query->whereNull('segment');
    }
}
