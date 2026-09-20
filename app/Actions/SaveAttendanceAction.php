<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Attendance;

class SaveAttendanceAction
{
    public function execute(array $data, int $markedBy): int
    {
        $count = 0;
        foreach ($data['attendance'] as $studentId => $status) {
            Attendance::updateOrCreate(
                ['student_id' => $studentId, 'date' => $data['date']],
                [
                    'edu_class_id' => $data['edu_class_id'],
                    'section_id'   => $data['section_id'] ?? null,
                    'status'       => $status,
                    'marked_by'    => $markedBy,
                ]
            );
            $count++;
        }

        return $count;
    }
}
