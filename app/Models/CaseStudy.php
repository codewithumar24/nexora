<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class CaseStudy extends Model
{
    use HasFactory;

    protected $table = 'case_studies';

    protected $fillable = [
        'company',
        'slug',
        'industry',
        'region',
        'headline',
        'challenge',
        'solution',
        'outcome',
        'metrics',
        'logo_path',
        'cover_path',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'metrics' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->orderBy('sort_order');
    }
}
