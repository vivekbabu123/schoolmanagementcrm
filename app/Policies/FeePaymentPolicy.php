<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FeeCollection;
use App\Models\FeePayment;
use App\Models\User;

class FeePaymentPolicy
{
    // Admin of the same institute, the student who paid, or that student's guardian.
    public function view(User $user, FeePayment $payment): bool
    {
        if ($user->institute_id !== $payment->institute_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        // Read the bill unscoped: the viewer may be browsing a different
        // academic session than the one this payment belongs to.
        $studentId = FeeCollection::withoutGlobalScopes()->whereKey($payment->fee_collection_id)->value('student_id');

        if ($user->isStudent()) {
            return $user->id === $studentId;
        }

        if ($user->isGuardian()) {
            return User::whereKey($studentId)->where('guardian_id', $user->id)->exists();
        }

        return false;
    }
}
