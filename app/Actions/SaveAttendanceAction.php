<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\EduClass;
use App\Models\User;

class SaveAttendanceAction
{
    // Only students actually in the given class (and section, if any) are
    // written; any other ids in the submitted array are ignored, so a
    // tampered form can't mark students of another class or institute.
    public function execute(array $data, int $markedBy): int
    {
        $class = EduClass::withoutGlobalScopes()->findOrFail($data['edu_class_id']);

        $allowed = User::where('institute_id', $class->institute_id)
            ->where('role', Role::Student->value)
            ->where('edu_class_id', $class->id)
            ->when($data['section_id'] ?? null, fn ($q, $sectionId) => $q->where('section_id', $sectionId))
            ->pluck('section_id', 'id');   // student id => their section

        $count = 0;
        foreach ($data['attendance'] as $studentId => $status) {
            if (! $allowed->has($studentId)) {
                continue;
            }

            Attendance::updateOrCreate(
                ['student_id' => $studentId, 'date' => $data['date']],
                [
                    'edu_class_id' => $data['edu_class_id'],
                    // The student's own section, so section-wise history is
                    // complete even when a whole class is marked at once.
                    'section_id'   => $allowed[$studentId],
                    'status'       => $status,
                    'marked_by'    => $markedBy,
                ]
            );
            $count++;
        }

        return $count;
    }
}
