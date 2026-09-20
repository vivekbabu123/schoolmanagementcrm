<?php
namespace App\Http\Controllers\Admin;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index(Request $request)
    {
        $institute = $this->institute();
        $status    = $request->get('status','pending');

        $leaves = LeaveApplication::where('institute_id', $institute->id)
            ->whereHas('applicant', fn($q) => $q->where('role', Role::Employee->value))
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->with(['applicant','reviewer'])
            ->latest()->paginate(20);

        $counts = [
            'pending'  => LeaveApplication::where('institute_id',$institute->id)->whereHas('applicant',fn($q)=>$q->where('role', Role::Employee->value))->where('status','pending')->count(),
            'approved' => LeaveApplication::where('institute_id',$institute->id)->whereHas('applicant',fn($q)=>$q->where('role', Role::Employee->value))->where('status','approved')->count(),
            'rejected' => LeaveApplication::where('institute_id',$institute->id)->whereHas('applicant',fn($q)=>$q->where('role', Role::Employee->value))->where('status','rejected')->count(),
        ];

        return view('admin.leaves.index', compact('leaves','status','counts','institute'));
    }

    public function review(Request $request, LeaveApplication $leave)
    {
        abort_if($leave->institute_id !== $this->institute()->id, 403);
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

        return redirect()->route('admin.leaves.index')->with('success', $data['action'] === 'approved' ? 'Leave approved.' : 'Leave rejected.');
    }
}