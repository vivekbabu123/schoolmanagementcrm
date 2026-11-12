<?php
namespace App\Http\Controllers\Admin;
use App\Actions\SaveExamResultsAction;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveExamResultsRequest;
use App\Http\Requests\Admin\StoreExamRequest;
use App\Models\EduClass;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ExamController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $institute = $this->institute();
        $exams   = Exam::where('institute_id',$institute->id)->with(['eduClass'])->withCount('results')->latest('exam_date')->paginate(20);
        $classes = EduClass::where('institute_id',$institute->id)->orderBy('order')->get();
        // Current-session names (scoped), for the create form's autocomplete.
        $examNames = Exam::where('institute_id',$institute->id)->pluck('name')
                         ->map(fn($n) => trim($n))->unique(fn($n) => \App\Support\ReportCard::normalize($n))->sort()->values();
        return view('admin.exams.index', compact('exams','classes','institute','examNames'));
    }

    public function store(StoreExamRequest $request)
    {
        $institute = $this->institute();
        $data = $request->validated();
        Exam::create(array_merge($data,['institute_id'=>$institute->id,'created_by'=>Auth::id()]));
        return redirect()->route('admin.exams.index')->with('success','Exam scheduled successfully.');
    }

    public function show(Exam $exam)
    {
        abort_if($exam->institute_id !== $this->institute()->id, 403);
        $exam->load('eduClass');
        $students = User::where('edu_class_id',$exam->edu_class_id)->where('role', Role::Student->value)->orderBy('name')->get();
        $results  = ExamResult::where('exam_id',$exam->id)->with('student')->get()->keyBy('student_id');
        return view('admin.exams.show', compact('exam','students','results'));
    }

    public function saveResults(SaveExamResultsRequest $request, Exam $exam, SaveExamResultsAction $action)
    {
        abort_if($exam->institute_id !== $this->institute()->id, 403);

        $action->execute($exam, $request->validated()['marks'], $request->boolean('mark_completed'));

        return back()->with('success','Results saved successfully.');
    }

    public function destroy(Exam $exam)
    {
        abort_if($exam->institute_id !== $this->institute()->id, 403);
        $exam->delete();
        return redirect()->route('admin.exams.index')->with('success','Exam deleted.');
    }
}