<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuizController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $quizzes = Quiz::where('institute_id', $institute->id)
            ->where('is_active', true)
            ->where(fn($q) => $q->whereNull('edu_class_id')->orWhere('edu_class_id', $user->edu_class_id))
            ->with('eduClass')
            ->withCount('questions')
            ->latest()
            ->get();

        $myAttempts = QuizAttempt::where('student_id', $user->id)
            ->pluck('quiz_id')
            ->toArray();

        return view('student.quizzes.index', compact('quizzes','myAttempts','institute','user'));
    }

    public function attempt(Quiz $quiz)
    {
        $user = Auth::user();
        abort_if(!$quiz->isAvailable(), 403, 'This quiz is not available.');

        $existing = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $user->id)->first();

        if ($existing?->isCompleted()) {
            return redirect()->route('student.quizzes.result', $existing);
        }

        if (!$existing) {
            $existing = QuizAttempt::create([
                'quiz_id'    => $quiz->id,
                'student_id' => $user->id,
                'started_at' => now(),
                'total_marks'=> $quiz->total_marks,
            ]);
        }

        $questions = $quiz->questions()->get();
        return view('student.quizzes.attempt', compact('quiz','questions','existing'));
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $user    = Auth::user();
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $user->id)
            ->whereNull('completed_at')
            ->firstOrFail();

        $answers     = $request->input('answers', []);
        $questions   = $quiz->questions()->get();
        $score       = 0;
        $correct     = 0;
        $wrong       = 0;

        foreach ($questions as $q) {
            $given = $answers[$q->id] ?? null;
            if ($given === $q->correct_answer) {
                $score  += $q->marks;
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

        return redirect()->route('student.quizzes.result', $attempt)
            ->with('success', 'Quiz submitted!');
    }

    public function result(QuizAttempt $attempt)
    {
        abort_if($attempt->student_id !== Auth::id(), 403);
        $attempt->load(['quiz.questions']);
        return view('student.quizzes.result', compact('attempt'));
    }
}
