<?php
namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\FeeCollection;
use App\Models\SelfAttendance;
use App\Models\ExamResult;
use App\Models\Notice;
use App\Models\User;
use App\Support\ReportCard;
use App\Support\StudentAttendance;
use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChildController extends Controller
{
    private function getChild(int $childId): User
    {
        $child = User::findOrFail($childId);
        $this->authorize('view', $child);
        return $child;
    }

    public function attendance(int $childId)
    {
        $child     = $this->getChild($childId);
        $institute = Auth::user()->institute;

        // Class attendance marked by the class teacher / admin (any session).
        $records = Attendance::withoutGlobalScopes()
            ->where('student_id', $child->id)
            ->with('markedBy')
            ->latest('date')
            ->paginate(20);

        $month   = StudentAttendance::month($child);
        $today   = StudentAttendance::today($child);
        $selfies = SelfAttendance::where('user_id', $child->id)->latest('date')->take(10)->get();

        return view('guardian.child.attendance', compact('child', 'records', 'month', 'today', 'selfies', 'institute'));
    }

    public function fees(int $childId)
    {
        $child     = $this->getChild($childId);
        $institute = Auth::user()->institute;

        $fees = FeeCollection::where('student_id', $child->id)
            ->with(['feeStructure', 'payments'])
            ->latest()
            ->paginate(15);

        $summary = [
            'total_billed' => FeeCollection::where('student_id', $child->id)->sum(DB::raw('amount + fine_amount')),
            'total_paid'   => FeeCollection::where('student_id', $child->id)->sum('paid_amount'),
            'pending'      => FeeCollection::where('student_id', $child->id)->whereIn('status',['pending','partial'])->count(),
        ];
        $summary['balance'] = $summary['total_billed'] - $summary['total_paid'];

        return view('guardian.child.fees', compact('child','fees','summary','institute'));
    }

    public function results(int $childId)
    {
        $child     = $this->getChild($childId);
        $institute = Auth::user()->institute;

        $results = ExamResult::where('student_id', $child->id)
            ->with(['exam.eduClass'])
            ->latest()
            ->paginate(15);

        $stats = [
            'total'  => ExamResult::where('student_id', $child->id)->count(),
            'passed' => ExamResult::where('student_id', $child->id)->where('result','pass')->count(),
        ];

        $reportCards = ReportCard::availableFor($child);

        return view('guardian.child.results', compact('child','results','stats','institute','reportCards'));
    }

    public function notices()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $notices = Notice::where('institute_id', $institute?->id)
            ->where('is_published', true)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at','>=',now()))
            ->with('creator')
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(20);

        return view('guardian.child.notices', compact('notices','institute','user'));
    }
}
