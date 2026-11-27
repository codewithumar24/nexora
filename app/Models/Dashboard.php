<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Dashboard extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id', 'user_id', 'name', 'slug', 'description',
        'is_default', 'is_shared', 'layout',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_shared' => 'boolean', 'layout' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $d) => $d->slug ??= Str::slug($d->name));
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function widgets(): HasMany
    {
        return $this->hasMany(DashboardWidget::class)->orderBy('sort_order');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
