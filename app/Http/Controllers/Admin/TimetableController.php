<?php
namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\Section;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TimetableController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index(Request $request)
    {
        $institute = $this->institute();

        $classes = EduClass::where('institute_id', $institute->id)
            ->with('sections')->orderBy('order')->orderBy('name')->get();

        $selectedClassId   = $request->input('class_id', $classes->first()?->id);
        $selectedSectionId = $request->input('section_id');

        $selectedClass   = $classes->firstWhere('id', $selectedClassId);
        $selectedSection = $selectedClass?->sections->firstWhere('id', $selectedSectionId);

        // Build timetable grid: day => [period => entry]
        $grid = [];
        if ($selectedClassId) {
            $entries = Timetable::where('institute_id', $institute->id)
                ->where('edu_class_id', $selectedClassId)
                ->where('section_id', $selectedSectionId ?: null)
                ->with('teacher')
                ->get();

            foreach (Timetable::days() as $day) {
                $grid[$day] = [];
            }
            foreach ($entries as $entry) {
                $grid[$entry->day_of_week][$entry->period_number] = $entry;
            }
        }

        $teachers = User::where('institute_id', $institute->id)
            ->where('role', Role::Teacher->value)->orderBy('name')->get(['id','name']);

        $maxPeriods = 8;

        return view('admin.timetable.index', compact(
            'classes','selectedClass','selectedSection',
            'selectedClassId','selectedSectionId',
            'grid','teachers','maxPeriods','institute'
        ));
    }

    public function store(Request $request)
    {
        $institute = $this->institute();

        $request->validate([
            'edu_class_id' => ['required','exists:edu_classes,id'],
            'section_id'   => ['nullable','exists:sections,id'],
            'day_of_week'  => ['required','in:monday,tuesday,wednesday,thursday,friday,saturday'],
            'period_number'=> ['required','integer','min:1','max:10'],
            'subject'      => ['required','string','max:100'],
            'teacher_id'   => ['nullable','exists:users,id'],
            'start_time'   => ['nullable','date_format:H:i'],
            'end_time'     => ['nullable','date_format:H:i','after:start_time'],
            'room'         => ['nullable','string','max:50'],
        ]);

        Timetable::updateOrCreate(
            [
                'institute_id'  => $institute->id,
                'edu_class_id'  => $request->edu_class_id,
                'section_id'    => $request->section_id ?: null,
                'day_of_week'   => $request->day_of_week,
                'period_number' => $request->period_number,
            ],
            [
                'subject'    => $request->subject,
                'teacher_id' => $request->teacher_id ?: null,
                'start_time' => $request->start_time ?: null,
                'end_time'   => $request->end_time ?: null,
                'room'       => $request->room ?: null,
            ]
        );

        return back()->with('success', 'Timetable entry saved.');
    }

    public function destroy(Timetable $timetable)
    {
        abort_if($timetable->institute_id !== $this->institute()->id, 403);
        $timetable->delete();
        return back()->with('success', 'Entry removed.');
    }

    public function bulkClear(Request $request)
    {
        $institute = $this->institute();
        $request->validate([
            'edu_class_id' => ['required','exists:edu_classes,id'],
            'section_id'   => ['nullable','exists:sections,id'],
        ]);

        Timetable::where('institute_id', $institute->id)
            ->where('edu_class_id', $request->edu_class_id)
            ->where('section_id', $request->section_id ?: null)
            ->delete();

        return back()->with('success', 'Timetable cleared for selected class.');
    }
}
