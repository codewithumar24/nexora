<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can('users.view') || $actor->id === $target->id;
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    /** An admin may not edit someone with more authority than they have. */
    public function update(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return true;
        }

        return $actor->can('users.update') && ($actor->outranks($target) || $actor->isSuperAdmin());
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->id !== $target->id
            && $actor->can('users.delete')
            && ($actor->outranks($target) || $actor->isSuperAdmin());
    }

    public function suspend(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && $actor->can('users.suspend') && $actor->outranks($target);
    }

    public function impersonate(User $actor, User $target): bool
    {
        return $actor->isSuperAdmin() && ! $target->isAdmin();
    }

    public function assignRoles(User $actor, User $target): bool
    {
        return $actor->can('roles.manage') && ($actor->outranks($target) || $actor->isSuperAdmin());
    }
}
