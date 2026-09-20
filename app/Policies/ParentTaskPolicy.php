<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ParentTask;
use App\Models\User;

class ParentTaskPolicy
{
    // Teacher removing a task they assigned
    public function delete(User $user, ParentTask $task): bool
    {
        return $user->id === $task->created_by;
    }

    // Guardian marking their own assigned task complete
    public function complete(User $user, ParentTask $task): bool
    {
        return $user->id === $task->guardian_id;
    }
}
