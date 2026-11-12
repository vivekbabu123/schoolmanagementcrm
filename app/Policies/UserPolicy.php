<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    // Admin removing a staff/student account from their own institute
    public function delete(User $authUser, User $user): bool
    {
        return $authUser->institute_id === $user->institute_id;
    }

    // Guardian viewing one of their own children's records
    public function view(User $authUser, User $child): bool
    {
        return $authUser->id === $child->guardian_id;
    }

    // Report card: the institute's admin, the student, or their guardian.
    public function viewReportCard(User $authUser, User $student): bool
    {
        if (! $student->isStudent() || $authUser->institute_id !== $student->institute_id) {
            return false;
        }

        return $authUser->isAdmin()
            || $authUser->id === $student->id
            || $authUser->id === $student->guardian_id;
    }
}
