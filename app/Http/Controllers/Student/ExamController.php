<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Support\ReportCard;
use Illuminate\Support\Facades\Auth;

class ExamController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $results = ExamResult::where('student_id', $user->id)
            ->with(['exam.eduClass'])
            ->latest()
            ->paginate(15);

        $exams = Exam::where('institute_id', $institute->id)
            ->where(function($q) use ($user) {
                $q->whereNull('edu_class_id')
                  ->orWhere('edu_class_id', $user->edu_class_id);
            })
            ->where('status','completed')
            ->whereDoesntHave('results', fn($q) => $q->where('student_id', $user->id))
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'total_exams'    => ExamResult::where('student_id', $user->id)->count(),
            'passed'         => ExamResult::where('student_id', $user->id)->where('result','pass')->count(),
            'avg_percentage' => ExamResult::where('student_id', $user->id)->with('exam')->get()
                                    ->avg(fn($r) => $r->percentage()),
        ];

        $reportCards = ReportCard::availableFor($user);

        return view('student.exams.index', compact('results','exams','stats','institute','user','reportCards'));
    }
}
