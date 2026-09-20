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

        $attendanceMonth = SelfAttendance::where('user_id', $user->id)
            ->whereMonth('date', now()->month)->whereYear('date', now()->year)->count();

        $stats = [
            'attendance_month'  => $attendanceMonth,
            'attendance_pct'    => now()->day > 0 ? round($attendanceMonth / now()->day * 100) : 0,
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

        return view('student.dashboard', compact('user','institute','stats','recentMaterials','myLeaves'));
    }
}
