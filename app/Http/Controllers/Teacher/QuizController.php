<?php
namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuizController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $user      = Auth::user();
        $institute = $this->institute();

        $quizzes = Quiz::where('institute_id', $institute->id)
            ->where('created_by', $user->id)
            ->with('eduClass')
            ->withCount('questions')
            ->withCount(['attempts' => fn($q) => $q->whereNotNull('completed_at')])
            ->latest()
            ->paginate(10);

        return view('teacher.quizzes.index', compact('quizzes','institute','user'));
    }

    public function create()
    {
        $institute = $this->institute();
        $classes   = EduClass::where('institute_id', $institute->id)->orderBy('order')->get();
        return view('teacher.quizzes.create', compact('classes','institute'));
    }

    public function store(Request $request)
    {
        $institute = $this->institute();
        $data = $request->validate([
            'title'            => ['required','string','max:255'],
            'subject'          => ['nullable','string','max:100'],
            'description'      => ['nullable','string'],
            'edu_class_id'     => ['nullable','exists:edu_classes,id'],
            'duration_minutes' => ['required','integer','min:1','max:300'],
            'is_active'        => ['boolean'],
            'starts_at'        => ['nullable','date'],
            'ends_at'          => ['nullable','date','after:starts_at'],
            'questions'        => ['required','array','min:1'],
            'questions.*.question'       => ['required','string'],
            'questions.*.option_a'       => ['required','string'],
            'questions.*.option_b'       => ['required','string'],
            'questions.*.option_c'       => ['nullable','string'],
            'questions.*.option_d'       => ['nullable','string'],
            'questions.*.correct_answer' => ['required','in:a,b,c,d'],
            'questions.*.marks'          => ['required','integer','min:1'],
        ]);

        $quiz = Quiz::create([
            'institute_id'     => $institute->id,
            'created_by'       => Auth::id(),
            'edu_class_id'     => $data['edu_class_id'] ?? null,
            'title'            => $data['title'],
            'subject'          => $data['subject'] ?? null,
            'description'      => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'is_active'        => $request->boolean('is_active'),
            'starts_at'        => $data['starts_at'] ?? null,
            'ends_at'          => $data['ends_at'] ?? null,
        ]);

        foreach ($data['questions'] as $i => $q) {
            QuizQuestion::create([
                'quiz_id'        => $quiz->id,
                'question'       => $q['question'],
                'option_a'       => $q['option_a'],
                'option_b'       => $q['option_b'],
                'option_c'       => $q['option_c'] ?? null,
                'option_d'       => $q['option_d'] ?? null,
                'correct_answer' => $q['correct_answer'],
                'marks'          => (int) $q['marks'],
                'sort_order'     => $i + 1,
            ]);
        }

        $quiz->recalcTotalMarks();

        return redirect()->route('teacher.quizzes.show', $quiz)
            ->with('success', 'Quiz created successfully.');
    }

    public function show(Quiz $quiz)
    {
        abort_if($quiz->created_by !== Auth::id(), 403);
        $quiz->load(['questions','eduClass']);
        $attempts = QuizAttempt::where('quiz_id', $quiz->id)
            ->whereNotNull('completed_at')
            ->with('student')
            ->latest('completed_at')
            ->paginate(20);
        $institute = $this->institute();
        return view('teacher.quizzes.show', compact('quiz','attempts','institute'));
    }

    public function toggle(Quiz $quiz)
    {
        abort_if($quiz->created_by !== Auth::id(), 403);
        $quiz->update(['is_active' => !$quiz->is_active]);
        return back()->with('success', $quiz->is_active ? 'Quiz activated.' : 'Quiz deactivated.');
    }

    public function destroy(Quiz $quiz)
    {
        abort_if($quiz->institute_id !== $this->institute()->id || $quiz->created_by !== Auth::id(), 403);
        $quiz->delete();
        return redirect()->route('teacher.quizzes.index')->with('success', 'Quiz deleted.');
    }
}
