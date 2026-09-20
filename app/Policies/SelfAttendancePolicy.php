<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SelfAttendance;
use App\Models\User;

class SelfAttendancePolicy
{
    // Viewing your own selfie attendance record
    public function view(User $user, SelfAttendance $attendance): bool
    {
        return $user->id === $attendance->user_id;
    }
}
