<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PoliceIncident;

class PoliceIncidentPolicy
{
    public function view(User $user, PoliceIncident $incident): bool
    {
        if ($user->isSuperUser() || $user->hasRole(['executive_boss', 'auditor'])) return true;
        if ($incident->is_confidential) {
            return $user->department_id === $incident->department_id && $user->hasPermissionTo('view_confidential_incidents');
        }
        return $user->hasPermissionTo('view_police');
    }

    public function update(User $user, PoliceIncident $incident): bool
    {
        if ($user->isSuperUser()) return true;
        return $user->department_id === $incident->department_id && $user->hasPermissionTo('manage_police');
    }

    public function approve(User $user, PoliceIncident $incident): bool
    {
        if ($user->isSuperUser() || $user->hasRole('executive_boss')) return true;
        return $user->department_id === $incident->department_id && $user->hasPermissionTo('approve_police_reports');
    }
}
