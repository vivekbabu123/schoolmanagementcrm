<?php
namespace App\Http\Controllers\Teacher;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use App\Models\SelfAttendance;
use App\Models\StudyMaterial;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $stats = [
            'total_students'    => User::where('institute_id', $institute->id)->where('role', Role::Student->value)->count(),
            'total_teachers'    => User::where('institute_id', $institute->id)->where('role', Role::Teacher->value)->count(),
            'my_materials'      => StudyMaterial::where('uploaded_by', $user->id)->count(),
            'pending_leaves'    => LeaveApplication::where('institute_id', $institute->id)
                                    ->whereHas('applicant', fn($q) => $q->where('role', Role::Student->value))
                                    ->where('status','pending')->count(),
            'attendance_month'  => SelfAttendance::where('user_id', $user->id)
                                    ->whereMonth('date', now()->month)
                                    ->whereYear('date', now()->year)->count(),
            'marked_today'      => SelfAttendance::where('user_id', $user->id)
                                    ->where('date', now()->toDateString())->exists(),
        ];

        $recentMaterials = StudyMaterial::where('uploaded_by', $user->id)
            ->latest()->take(5)->with('eduClass')->get();

        $pendingLeaves = LeaveApplication::where('institute_id', $institute->id)
            ->whereHas('applicant', fn($q) => $q->where('role', Role::Student->value))
            ->where('status','pending')
            ->with('applicant')->latest()->take(5)->get();

        return view('teacher.dashboard', compact('user','institute','stats','recentMaterials','pendingLeaves'));
    }
}
