<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AcademicSession;
use App\Models\Enrollment;
use App\Models\User;

class EnrollStudentAction
{
    // Creates/updates this student's enrollment for the institute's current
    // academic session, and keeps User::edu_class_id/section_id in sync as
    // a fast "current class" cache. No-ops (enrollment-wise) if no class is
    // given yet, or if the institute has no current session.
    public function execute(User $student, ?int $eduClassId, ?int $sectionId, string $status = 'enrolled'): ?Enrollment
    {
        $student->update([
            'edu_class_id' => $eduClassId,
            'section_id'   => $sectionId,
        ]);

        if (! $eduClassId) {
            return null;
        }

        $session = AcademicSession::currentFor($student->institute_id);

        if (! $session) {
            return null;
        }

        return Enrollment::updateOrCreate(
            [
                'academic_session_id' => $session->id,
                'student_id'          => $student->id,
            ],
            [
                'institute_id' => $student->institute_id,
                'edu_class_id' => $eduClassId,
                'section_id'   => $sectionId,
                'status'       => $status,
            ]
        );
    }
}
