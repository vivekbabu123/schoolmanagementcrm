<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use App\Models\Salary;
use App\Models\SelfAttendance;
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
            'attendance_month' => $attendanceMonth,
            'attendance_pct'   => now()->day > 0 ? round($attendanceMonth / now()->day * 100) : 0,
            'pending_leaves'   => LeaveApplication::where('user_id', $user->id)->where('status','pending')->count(),
            'approved_leaves'  => LeaveApplication::where('user_id', $user->id)->where('status','approved')->count(),
            'documents_count'  => UserDocument::where('user_id', $user->id)->count(),
            'marked_today'     => SelfAttendance::where('user_id', $user->id)
                                    ->where('date', now()->toDateString())->exists(),
        ];

        $lastSalary = Salary::where('user_id', $user->id)
            ->where('status','paid')->latest('paid_date')->first();

        $recentLeaves = LeaveApplication::where('user_id', $user->id)
            ->latest()->take(5)->get();

        return view('employee.dashboard', compact('user','institute','stats','lastSalary','recentLeaves'));
    }
}
