<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AcademicSession;
use App\Models\Enrollment;
use App\Models\User;

class PromoteStudentsAction
{
    // Moves each given student into $targetClassId/$targetSectionId for
    // $targetSession: closes their enrollment in whichever session is still
    // "current" at this point (marking it 'promoted'), creates their new
    // enrollment, and syncs User::edu_class_id/section_id to match - so the
    // promotion takes effect immediately, not just once the new session
    // becomes current. Call this before StartNewAcademicSessionAction so
    // "current" still resolves to the OLD session while closing it out.
    public function execute(AcademicSession $targetSession, array $studentIds, int $targetClassId, ?int $targetSectionId): int
    {
        $count = 0;

        foreach (User::whereIn('id', $studentIds)->get() as $student) {
            $oldEnrollment = $student->currentEnrollment();
            if ($oldEnrollment) {
                $oldEnrollment->update(['status' => 'promoted']);
            }

            Enrollment::updateOrCreate(
                [
                    'academic_session_id' => $targetSession->id,
                    'student_id'          => $student->id,
                ],
                [
                    'institute_id' => $student->institute_id,
                    'edu_class_id' => $targetClassId,
                    'section_id'   => $targetSectionId,
                    'status'       => 'enrolled',
                ]
            );

            $student->update([
                'edu_class_id' => $targetClassId,
                'section_id'   => $targetSectionId,
            ]);

            $count++;
        }

        return $count;
    }
}
