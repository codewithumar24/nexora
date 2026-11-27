<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function view(User $user, Report $report): bool
    {
        return $report->organization_id === $user->current_organization_id || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSubscribed() || $user->isAdmin();
    }

    public function delete(User $user, Report $report): bool
    {
        return $report->user_id === $user->id || $user->isAdmin();
    }
}
