<?php
namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\EduClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $institute = $this->institute();
        $classes   = $institute->classes()->with('sections')->get();
        $today     = now()->toDateString();
        return view('admin.attendance.index', compact('institute','classes','today'));
    }

    public function mark(Request $request)
    {
        $request->validate([
            'edu_class_id' => ['required','exists:edu_classes,id'],
            'section_id'   => ['nullable','exists:sections,id'],
            'date'         => ['required','date','before_or_equal:today'],
        ]);

        $institute  = $this->institute();
        $classId    = $request->edu_class_id;
        $sectionId  = $request->section_id;
        $date       = $request->date;

        $class = EduClass::where('id', $classId)->where('institute_id', $institute->id)->firstOrFail();

        $query = User::where('institute_id', $institute->id)->where('role', Role::Student->value)
                     ->where('edu_class_id', $classId);
        if ($sectionId) $query->where('section_id', $sectionId);
        $students = $query->get();

        // Existing attendance for this date
        $existing = Attendance::whereIn('student_id', $students->pluck('id'))
                              ->where('date', $date)
                              ->pluck('status', 'student_id');

        return view('admin.attendance.mark',
            compact('institute','class','students','date','sectionId','existing'));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'edu_class_id'     => ['required','exists:edu_classes,id'],
            'section_id'       => ['nullable','exists:sections,id'],
            'date'             => ['required','date','before_or_equal:today'],
            'attendance'       => ['required','array'],
            'attendance.*'     => ['in:present,absent,late,excused'],
        ]);

        $institute = $this->institute();
        $class = EduClass::where('id', $data['edu_class_id'])
                         ->where('institute_id', $institute->id)->firstOrFail();

        foreach ($data['attendance'] as $studentId => $status) {
            Attendance::updateOrCreate(
                ['student_id' => $studentId, 'date' => $data['date']],
                [
                    'edu_class_id' => $data['edu_class_id'],
                    'section_id'   => $data['section_id'] ?? null,
                    'status'       => $status,
                    'marked_by'    => Auth::id(),
                ]
            );
        }

        return redirect()->route('admin.attendance.index')
                         ->with('success', 'Attendance saved for ' . $data['date'] . '.');
    }

    public function history(Request $request)
    {
        $institute  = $this->institute();
        $classes    = $institute->classes()->with('sections')->get();
        $classId    = $request->query('edu_class_id');
        $sectionId  = $request->query('section_id');
        $month      = $request->query('month', now()->format('Y-m'));

        $records = collect();
        if ($classId) {
            [$year, $mon] = explode('-', $month);
            $records = Attendance::where('edu_class_id', $classId)
                ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
                ->whereYear('date', $year)->whereMonth('date', $mon)
                ->with('student')
                ->orderBy('date')->get()
                ->groupBy('student_id');
        }
        return view('admin.attendance.history', compact('institute','classes','records','classId','sectionId','month'));
    }
}
