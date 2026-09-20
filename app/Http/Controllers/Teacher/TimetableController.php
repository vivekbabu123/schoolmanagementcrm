<?php
namespace App\Http\Controllers\Teacher;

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
            ->where('teacher_id', $user->id)
            ->with(['eduClass','section'])
            ->get();

        // group by day
        $grid = [];
        foreach (Timetable::days() as $day) {
            $grid[$day] = $entries->where('day_of_week', $day)->sortBy('period_number')->values();
        }

        return view('teacher.timetable.index', compact('grid','user','institute'));
    }
}
