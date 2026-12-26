<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use App\Models\SelfAttendance;
use App\Models\StudyMaterial;
use App\Models\UserDocument;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        // Class attendance (falls back to selfie check-ins if the institute doesn't mark it).
        $month = \App\Support\StudentAttendance::month($user);

        $stats = [
            'attendance_month'  => $month['attended'],
            'attendance_pct'    => $month['pct'],
            'materials_count'   => StudyMaterial::where('institute_id', $institute->id)
                                    ->where('is_published', true)->count(),
            'pending_leaves'    => LeaveApplication::where('user_id', $user->id)->where('status','pending')->count(),
            'documents_count'   => UserDocument::where('user_id', $user->id)->count(),
            'marked_today'      => SelfAttendance::where('user_id', $user->id)
                                    ->where('date', now()->toDateString())->exists(),
        ];

        $recentMaterials = StudyMaterial::where('institute_id', $institute->id)
            ->where('is_published', true)->latest()->take(4)->with('eduClass')->get();

        $myLeaves = LeaveApplication::where('user_id', $user->id)
            ->latest()->take(5)->get();

        // Today's homework, plus anything still to submit today or tomorrow.
        $homework = \App\Support\Modules::allowedFor($user, 'homework')
            ? \App\Models\Homework::forStudent($user)
                ->where(fn ($q) => $q->whereDate('assigned_on', today())
                    ->orWhereBetween('due_date', [today()->toDateString(), today()->addDay()->toDateString()]))
                ->with('teacher')->orderBy('subject')->get()
            : collect();

        return view('student.dashboard', compact('user','institute','stats','recentMaterials','myLeaves','homework'));
    }
}
