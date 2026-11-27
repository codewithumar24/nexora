<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function view(User $user, Organization $org): bool
    {
        return $this->isMember($user, $org) || $user->can('workspaces.view');
    }

    public function update(User $user, Organization $org): bool
    {
        return $org->owner_id === $user->id || $user->can('workspace.update');
    }

    public function manageMembers(User $user, Organization $org): bool
    {
        return $org->owner_id === $user->id || $user->can('workspace.members');
    }

    public function delete(User $user, Organization $org): bool
    {
        return $org->owner_id === $user->id || $user->isSuperAdmin();
    }

    protected function isMember(User $user, Organization $org): bool
    {
        return $org->owner_id === $user->id || $org->members()->whereKey($user->id)->exists();
    }
}
