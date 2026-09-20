<?php
namespace App\Http\Controllers\Teacher;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    public function index()
    {
        $teacher   = Auth::user();
        $institute = $teacher->institute;

        // Teacher reviews leave for students of their institute
        $pending  = LeaveApplication::where('institute_id', $institute->id)
            ->whereHas('applicant', fn($q) => $q->where('role', Role::Student->value))
            ->where('status','pending')
            ->with('applicant')
            ->latest()->get();

        $history  = LeaveApplication::where('institute_id', $institute->id)
            ->whereHas('applicant', fn($q) => $q->where('role', Role::Student->value))
            ->whereIn('status',['approved','rejected'])
            ->with(['applicant','reviewer'])
            ->latest('reviewed_at')
            ->paginate(20);

        return view('teacher.leaves.index', compact('pending','history','teacher'));
    }

    public function review(Request $request, LeaveApplication $leave)
    {
        abort_if($leave->institute_id !== Auth::user()->institute_id, 403);
        abort_if($leave->status !== 'pending', 409, 'Already reviewed.');

        $data = $request->validate([
            'action'           => ['required','in:approved,rejected'],
            'reviewer_remarks' => ['nullable','string','max:500'],
        ]);

        $leave->update([
            'status'           => $data['action'],
            'reviewed_by'      => Auth::id(),
            'reviewed_at'      => now(),
            'reviewer_remarks' => $data['reviewer_remarks'] ?? null,
        ]);

        $msg = $data['action'] === 'approved' ? 'Leave approved.' : 'Leave rejected.';
        return redirect()->route('teacher.leaves.index')->with('success', $msg);
    }
}