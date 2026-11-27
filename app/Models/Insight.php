<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Insight extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'metric_id',
        'headline',
        'body',
        'impact',
        'confidence',
        'evidence',
        'period_start',
        'period_end',
        'is_pinned',
        'dismissed_at',
    ];

    protected function casts(): array
    {
        return [
            'evidence' => 'array',
            'period_start' => 'date',
            'period_end' => 'date',
            'is_pinned' => 'boolean',
            'dismissed_at' => 'datetime',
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

    public function scopeVisible($query)
    {
        return $query->whereNull('dismissed_at')->orderByDesc('is_pinned')->latest();
    }
}
