<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use Illuminate\Support\Facades\Auth;

class TimetableController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $entries = Timetable::where('institute_id', $institute->id)
            ->where('edu_class_id', $user->edu_class_id)
            ->where(function ($q) use ($user) {
                $q->where('section_id', $user->section_id)
                  ->orWhereNull('section_id');
            })
            ->with('teacher')
            ->get();

        $grid = [];
        foreach (Timetable::days() as $day) {
            $grid[$day] = $entries->where('day_of_week', $day)->sortBy('period_number')->values();
        }

        $today = strtolower(now()->format('l'));

        return view('student.timetable.index', compact('grid','user','institute','today'));
    }
}
