<?php

namespace App\Policies;

use App\Models\User;
use App\Models\MeterReading;

class MeterReadingPolicy
{
    public function view(User $user, MeterReading $reading): bool
    {
        if ($user->isSuperUser() || $user->hasRole(['executive_boss', 'auditor'])) return true;
        return $user->department_id === $reading->department_id;
    }

    public function approve(User $user, MeterReading $reading): bool
    {
        if ($user->isSuperUser()) return true;
        return $user->department_id === $reading->department_id && $user->hasPermissionTo('approve_meter_readings');
    }
}
