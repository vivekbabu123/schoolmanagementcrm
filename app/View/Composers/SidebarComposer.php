<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Enums\Role;
use App\Models\LeaveApplication;
use App\Models\ParentTask;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with([
            'sidebarPendingLeaves' => $this->pendingLeavesCount($user),
            'sidebarPendingTasks'  => $this->pendingTasksCount($user),
        ]);
    }

    // Admin reviews employee leaves, teacher reviews student leaves.
    private function pendingLeavesCount(?User $user): int
    {
        if (! $user || ! in_array($user->role, [Role::Admin, Role::Teacher], true)) {
            return 0;
        }

        $applicantRole = $user->role === Role::Admin ? Role::Employee : Role::Student;

        // No institute_id filter needed: LeaveApplication's BelongsToInstitute
        // global scope already restricts this to the logged-in user's institute.
        return LeaveApplication::whereHas('applicant', fn ($q) => $q->where('role', $applicantRole->value))
            ->where('status', 'pending')
            ->count();
    }

    private function pendingTasksCount(?User $user): int
    {
        if (! $user || $user->role !== Role::Guardian) {
            return 0;
        }

        return ParentTask::where('guardian_id', $user->id)
            ->where('status', 'pending')
            ->count();
    }
}
