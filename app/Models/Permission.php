<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'group', 'description', 'is_dangerous',
    ];

    protected function casts(): array
    {
        return ['is_dangerous' => 'boolean'];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['granted', 'expires_at'])
            ->withTimestamps();
    }

    /** All permissions keyed by their group, for the role editor UI. */
    public static function grouped()
    {
        return static::orderBy('group')->orderBy('name')->get()->groupBy('group');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
