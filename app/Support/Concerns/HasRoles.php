<?php

namespace App\Support\Concerns;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Role and permission behaviour for the User model.
 *
 * Resolution order, strongest first:
 *   1. A direct permission row with granted = false  → always denied
 *   2. A direct permission row with granted = true   → allowed
 *   3. Any permission on any of the user's roles     → allowed
 *   4. Otherwise                                     → denied
 *
 * The resolved set is cached per user and busted whenever roles or direct
 * grants change.
 */
trait HasRoles
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)
            ->withPivot(['assigned_by', 'expires_at'])
            ->withTimestamps();
    }

    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)
            ->withPivot(['granted', 'expires_at'])
            ->withTimestamps();
    }

    /* ------------------------------------------------------------------
     | Reading
     |------------------------------------------------------------------*/

    public function hasRole(string $slug): bool
    {
        return $this->activeRoles()->contains('slug', $slug);
    }

    public function hasAnyRole(array|string $slugs): bool
    {
        $slugs = (array) $slugs;

        return $this->activeRoles()->pluck('slug')->intersect($slugs)->isNotEmpty();
    }

    public function hasAllRoles(array $slugs): bool
    {
        return collect($slugs)->every(fn ($slug) => $this->hasRole($slug));
    }

    public function hasPermission(string $slug): bool
    {
        return in_array($slug, $this->permissionSlugs(), true);
    }

    public function hasAnyPermission(array $slugs): bool
    {
        return count(array_intersect($slugs, $this->permissionSlugs())) > 0;
    }

    public function hasAllPermissions(array $slugs): bool
    {
        return count(array_intersect($slugs, $this->permissionSlugs())) === count($slugs);
    }

    /** Wildcard aware: "invoices.*" matches invoices.view, invoices.delete, ... */
    public function can($abilities, $arguments = []): bool
    {
        if (is_string($abilities) && str_contains($abilities, '.') && empty($arguments)) {
            if ($this->isSuperAdmin()) {
                return true;
            }

            if (str_ends_with($abilities, '.*')) {
                $prefix = substr($abilities, 0, -1);

                return collect($this->permissionSlugs())->contains(fn ($p) => str_starts_with($p, $prefix));
            }

            if ($this->hasPermission($abilities)) {
                return true;
            }
        }

        return parent::can($abilities, $arguments);
    }

    public function isSuperAdmin(): bool
    {
        return $this->activeRoles()->contains('slug', 'super-admin');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['super-admin', 'admin']);
    }

    /** Highest authority level across the user's roles. */
    public function roleLevel(): int
    {
        return (int) $this->activeRoles()->max('level');
    }

    public function primaryRole(): ?Role
    {
        return $this->activeRoles()->sortByDesc('level')->first();
    }

    /** True when this user outranks another — used to stop lateral privilege edits. */
    public function outranks(self $other): bool
    {
        return $this->roleLevel() > $other->roleLevel();
    }

    /* ------------------------------------------------------------------
     | Writing
     |------------------------------------------------------------------*/

    public function assignRole(Role|string $role, ?int $assignedBy = null): static
    {
        $role = $role instanceof Role ? $role : Role::where('slug', $role)->firstOrFail();

        $this->roles()->syncWithoutDetaching([
            $role->id => ['assigned_by' => $assignedBy],
        ]);

        return $this->flushPermissionCache();
    }

    public function removeRole(Role|string $role): static
    {
        $role = $role instanceof Role ? $role : Role::where('slug', $role)->firstOrFail();
        $this->roles()->detach($role->id);

        return $this->flushPermissionCache();
    }

    public function syncRoles(array $roles): static
    {
        $ids = collect($roles)->map(fn ($r) => $r instanceof Role
            ? $r->id
            : (is_numeric($r) ? (int) $r : Role::where('slug', $r)->value('id'))
        )->filter()->all();

        $this->roles()->sync($ids);

        return $this->flushPermissionCache();
    }

    public function grantPermission(Permission|string $permission): static
    {
        return $this->setDirectPermission($permission, true);
    }

    public function revokePermission(Permission|string $permission): static
    {
        return $this->setDirectPermission($permission, false);
    }

    public function clearDirectPermission(Permission|string $permission): static
    {
        $permission = $permission instanceof Permission
            ? $permission
            : Permission::where('slug', $permission)->firstOrFail();

        $this->directPermissions()->detach($permission->id);

        return $this->flushPermissionCache();
    }

    protected function setDirectPermission(Permission|string $permission, bool $granted): static
    {
        $permission = $permission instanceof Permission
            ? $permission
            : Permission::where('slug', $permission)->firstOrFail();

        $this->directPermissions()->syncWithoutDetaching([
            $permission->id => ['granted' => $granted],
        ]);

        return $this->flushPermissionCache();
    }

    /* ------------------------------------------------------------------
     | Resolution
     |------------------------------------------------------------------*/

    public function activeRoles(): Collection
    {
        return $this->relationLoaded('roles')
            ? $this->roles->filter(fn ($r) => ! $r->pivot->expires_at || $r->pivot->expires_at->isFuture())
            : $this->roles()->get()->filter(fn ($r) => ! $r->pivot->expires_at || $r->pivot->expires_at->isFuture());
    }

    public function permissionSlugs(): array
    {
        return Cache::remember($this->permissionCacheKey(), now()->addMinutes(30), function () {
            if ($this->isSuperAdmin()) {
                return Permission::pluck('slug')->all();
            }

            $fromRoles = $this->activeRoles()
                ->loadMissing('permissions')
                ->flatMap(fn ($role) => $role->permissions->pluck('slug'))
                ->unique();

            $direct = $this->directPermissions()->get()
                ->filter(fn ($p) => ! $p->pivot->expires_at || $p->pivot->expires_at->isFuture());

            $granted = $direct->where('pivot.granted', true)->pluck('slug');
            $denied  = $direct->where('pivot.granted', false)->pluck('slug');

            return $fromRoles->merge($granted)->unique()->diff($denied)->values()->all();
        });
    }

    public function flushPermissionCache(): static
    {
        Cache::forget($this->permissionCacheKey());
        $this->unsetRelation('roles')->unsetRelation('directPermissions');

        return $this;
    }

    protected function permissionCacheKey(): string
    {
        return "nexora.permissions.user.{$this->getKey()}";
    }
}
