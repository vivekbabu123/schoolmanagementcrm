<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Exam;
use App\Models\ExamResult;

class SaveExamResultsAction
{
    public function execute(Exam $exam, array $marks, bool $markCompleted = false): int
    {
        $count = 0;
        foreach ($marks as $studentId => $studentMarks) {
            if ($studentMarks === null || $studentMarks === '') {
                continue;
            }

            $pct    = $exam->max_marks > 0 ? ($studentMarks / $exam->max_marks * 100) : 0;
            $grade  = ExamResult::calcGrade($pct);
            $result = $studentMarks >= $exam->pass_marks ? 'pass' : 'fail';

            ExamResult::updateOrCreate(
                ['exam_id' => $exam->id, 'student_id' => $studentId],
                ['marks_obtained' => $studentMarks, 'grade' => $grade, 'result' => $result]
            );
            $count++;
        }

        if ($markCompleted) {
            $exam->update(['status' => 'completed']);
        }

        return $count;
    }
}
