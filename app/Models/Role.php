<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'level', 'color', 'is_system', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_system'  => 'boolean',
            'is_default' => 'boolean',
            'level'      => 'integer',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['assigned_by', 'expires_at'])
            ->withTimestamps();
    }

    public function hasPermission(string $slug): bool
    {
        return $this->permissions->contains('slug', $slug);
    }

    /** Replace the role's permission set in one call. */
    public function syncPermissions(array $slugsOrIds): void
    {
        $ids = collect($slugsOrIds)->map(function ($value) {
            return is_numeric($value)
                ? (int) $value
                : Permission::where('slug', $value)->value('id');
        })->filter()->all();

        $this->permissions()->sync($ids);
    }

    public function scopeAssignable($query)
    {
        return $query->orderByDesc('level');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
