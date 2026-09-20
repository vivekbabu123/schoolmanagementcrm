<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LeaveApplication;
use App\Models\User;

class LeaveApplicationPolicy
{
    // Applicant withdrawing their own leave application
    public function delete(User $user, LeaveApplication $leave): bool
    {
        return $user->id === $leave->user_id;
    }
}
