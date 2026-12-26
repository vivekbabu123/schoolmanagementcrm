<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Enums\Role;
use App\Models\AcademicSession;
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
            'sidebarPendingLeaves'   => $this->pendingLeavesCount($user),
            'sidebarPendingTasks'    => $this->pendingTasksCount($user),
            'sidebarPendingUpi'      => $user?->role === Role::Admin ? \App\Models\FeePaymentRequest::where('status', 'pending')->count() : 0,
            'sidebarDueEnquiries'    => $user?->role === Role::Admin ? \App\Models\Enquiry::whereIn('status', ['new', 'follow_up', 'visited'])->whereDate('next_follow_up', '<=', today())->count() : 0,
            'sidebarCurrentSession'  => $this->currentSession($user),
            'sidebarViewingSession'  => $this->viewingSession($user),
            'sidebarAllSessions'     => $this->allSessions($user),
        ]);
    }

    // Only Admin manages/browses academic sessions for now.
    private function currentSession(?User $user)
    {
        if (! $user || $user->role !== Role::Admin || ! $user->institute_id) {
            return null;
        }

        return AcademicSession::currentFor($user->institute_id);
    }

    private function viewingSession(?User $user)
    {
        if (! $user || $user->role !== Role::Admin || ! $user->institute_id) {
            return null;
        }

        $viewingId = session('viewing_academic_session_id');
        if (! $viewingId) {
            return null;
        }

        return AcademicSession::where('institute_id', $user->institute_id)->find($viewingId);
    }

    private function allSessions(?User $user)
    {
        if (! $user || $user->role !== Role::Admin || ! $user->institute_id) {
            return collect();
        }

        return AcademicSession::where('institute_id', $user->institute_id)->orderByDesc('start_date')->get();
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
