<?php
namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\FeeCollection;
use App\Models\SelfAttendance;
use App\Models\ExamResult;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $children = $user->children()->with(['eduClass','section'])->get();
        $child    = $children->first();

        $childStats = null;
        if ($child) {
            $attendanceMonth = SelfAttendance::where('user_id', $child->id)
                ->whereMonth('date', now()->month)->whereYear('date', now()->year)->count();

            $childStats = [
                'attendance_month' => $attendanceMonth,
                'attendance_pct'   => now()->day > 0 ? round($attendanceMonth / now()->day * 100) : 0,
                'pending_fees'     => FeeCollection::where('student_id', $child->id)
                                        ->whereIn('status',['pending','partial'])->count(),
                'total_results'    => ExamResult::where('student_id', $child->id)->count(),
            ];
        }

        $notices = Notice::where('institute_id', $institute?->id)
            ->where('is_published', true)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at','>=',now()))
            ->where(fn($q) => $q->whereNull('target_roles')
                ->orWhereJsonContains('target_roles','parent'))
            ->orderByDesc('is_pinned')->latest()->take(5)->get();

        return view('guardian.dashboard', compact('user','institute','children','child','childStats','notices'));
    }
}
