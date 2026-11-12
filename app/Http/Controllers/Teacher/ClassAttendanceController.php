<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Actions\SaveAttendanceAction;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\EduClass;
use App\Models\User;
use App\Support\ClassTeacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Daily student attendance by the class teacher (the teacher's own selfie
// attendance lives in SelfAttendanceController).
class ClassAttendanceController extends Controller
{
    // How far back a class teacher may enter or correct attendance; older
    // corrections go through the admin.
    public const EDIT_WINDOW_DAYS = 7;

    public function index()
    {
        $teacher = Auth::user();
        $groups  = ClassTeacher::groupsFor($teacher);
        $today   = today()->toDateString();

        // Whether today's attendance is already in, per group.
        $groups = $groups->map(function ($g) use ($today) {
            $studentIds = $this->students($g['class']->id, $g['section']?->id)->pluck('id');
            $g['students'] = $studentIds->count();
            $g['marked']   = $studentIds->isNotEmpty() && Attendance::whereIn('student_id', $studentIds)->where('date', $today)->count() >= $studentIds->count();
            return $g;
        });

        return view('teacher.class-attendance.index', [
            'institute' => $teacher->institute,
            'groups'    => $groups,
            'today'     => $today,
            'minDate'   => today()->subDays(self::EDIT_WINDOW_DAYS)->toDateString(),
        ]);
    }

    public function mark(Request $request)
    {
        $data = $this->validated($request);
        $teacher = Auth::user();

        $class    = EduClass::where('institute_id', $teacher->institute_id)->findOrFail($data['edu_class_id']);
        $students = $this->students($class->id, $data['section_id'] ?? null)->orderBy('name')->get();
        $existing = Attendance::whereIn('student_id', $students->pluck('id'))->where('date', $data['date'])->pluck('status', 'student_id');

        // Same marking screen as the admin's, posting to the teacher route.
        return view('admin.attendance.mark', [
            'institute' => $teacher->institute,
            'class'     => $class,
            'students'  => $students,
            'date'      => $data['date'],
            'sectionId' => $data['section_id'] ?? null,
            'existing'  => $existing,
            'saveUrl'   => route('teacher.class-attendance.save'),
            'backUrl'   => route('teacher.class-attendance.index'),
        ]);
    }

    public function save(Request $request, SaveAttendanceAction $action)
    {
        $data = $this->validated($request, withMarks: true);

        $count = $action->execute($data, Auth::id());

        return redirect()->route('teacher.class-attendance.index')
            ->with('success', "Attendance saved for {$count} student(s) on " . \Carbon\Carbon::parse($data['date'])->format('d M Y') . '.');
    }

    private function validated(Request $request, bool $withMarks = false): array
    {
        $rules = [
            'edu_class_id' => ['required', 'integer'],
            'section_id'   => ['nullable', 'integer'],
            'date'         => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . today()->subDays(self::EDIT_WINDOW_DAYS)->toDateString()],
        ];
        if ($withMarks) {
            $rules['attendance']   = ['required', 'array'];
            $rules['attendance.*'] = ['in:present,absent,late,excused'];
        }

        $data = $request->validate($rules, [
            'date.after_or_equal' => 'Class teachers can enter attendance for the last ' . self::EDIT_WINDOW_DAYS . ' days only. Ask the admin for older changes.',
        ]);

        // Request values arrive as strings; normalise once for strict_types callers.
        $data['edu_class_id'] = (int) $data['edu_class_id'];
        $data['section_id']   = ! empty($data['section_id']) ? (int) $data['section_id'] : null;

        abort_unless(
            ClassTeacher::canMark(Auth::user(), $data['edu_class_id'], $data['section_id']),
            403,
            'You are not the class teacher of this class.'
        );

        return $data;
    }

    private function students(int $classId, ?int $sectionId)
    {
        return User::where('institute_id', Auth::user()->institute_id)
            ->where('role', Role::Student->value)
            ->where('edu_class_id', $classId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId));
    }
}
