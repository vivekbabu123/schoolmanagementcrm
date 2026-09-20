<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Quiz;
use App\Models\QuizAttempt;

class SubmitQuizAttemptAction
{
    public function execute(QuizAttempt $attempt, Quiz $quiz, array $answers): QuizAttempt
    {
        $questions = $quiz->questions()->get();
        $score     = 0;
        $correct   = 0;
        $wrong     = 0;

        foreach ($questions as $q) {
            $given = $answers[$q->id] ?? null;
            if ($given === $q->correct_answer) {
                $score += $q->marks;
                $correct++;
            } elseif ($given !== null) {
                $wrong++;
            }
        }

        $attempt->update([
            'answers'       => $answers,
            'score'         => $score,
            'total_marks'   => $quiz->total_marks,
            'correct_count' => $correct,
            'wrong_count'   => $wrong,
            'completed_at'  => now(),
        ]);

        return $attempt->fresh();
    }
}
