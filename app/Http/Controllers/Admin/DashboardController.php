<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\Exam;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\Salary;
use App\Models\StudyMaterial;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $institute = Auth::user()->institute;

        $stats = [
            'total_teachers'  => User::where('institute_id', $institute->id)->where('role', 'teacher')->count(),
            'total_students'  => User::where('institute_id', $institute->id)->where('role', 'student')->count(),
            'total_employees' => User::where('institute_id', $institute->id)->where('role', 'employee')->count(),
            'total_guardians' => User::where('institute_id', $institute->id)->where('role', 'parent')->count(),
            'total_classes'   => EduClass::where('institute_id', $institute->id)->count(),
        ];

        $recent_users = User::where('institute_id', $institute->id)
            ->where('role', '!=', 'admin')
            ->latest()
            ->take(5)
            ->get();

        // Fee collection — last 6 months
        $feeMonths = collect();
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $feeMonths->push([
                'label'  => $dt->format('M y'),
                'amount' => 0,
            ]);
        }

        // Role distribution for pie chart
        $roleCounts = [
            $stats['total_teachers'],
            $stats['total_students'],
            $stats['total_employees'],
            $stats['total_guardians'],
        ];

        // Upcoming exams
        $upcomingExams = Exam::where('institute_id', $institute->id)
            ->where('exam_date', '>=', now()->toDateString())
            ->where('status', 'scheduled')
            ->orderBy('exam_date')
            ->take(5)
            ->with('eduClass')
            ->get();

        // Pinned notices
        $pinnedNotices = Notice::where('institute_id', $institute->id)
            ->where('is_pinned', true)
            ->where('is_published', true)
            ->latest()
            ->take(3)
            ->get();

        // Current month salary summary
        $salarySummary = [
            'paid'    => Salary::where('institute_id',$institute->id)->where('month',now()->month)->where('year',now()->year)->where('status','paid')->sum('net_salary'),
            'pending' => Salary::where('institute_id',$institute->id)->where('month',now()->month)->where('year',now()->year)->where('status','pending')->sum('net_salary'),
        ];

        return view('admin.dashboard', compact(
            'stats','recent_users','institute',
            'feeMonths','roleCounts',
            'upcomingExams','pinnedNotices','salarySummary'
        ));
    }
}
