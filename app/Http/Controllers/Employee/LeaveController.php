<?php
namespace App\Http\Controllers\Employee;
use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    public function index()
    {
        $emp    = Auth::user();
        $leaves = LeaveApplication::where('user_id', $emp->id)
            ->with('reviewer')->latest()->paginate(15);
        $pending = LeaveApplication::where('user_id', $emp->id)->where('status','pending')->count();
        return view('employee.leaves.index', compact('leaves','emp','pending'));
    }

    public function store(Request $request)
    {
        $emp  = Auth::user();
        $data = $request->validate([
            'leave_type' => ['required','in:sick,casual,emergency,maternity,other'],
            'from_date'  => ['required','date','after_or_equal:today'],
            'to_date'    => ['required','date','after_or_equal:from_date'],
            'reason'     => ['required','string','max:1000'],
        ]);
        LeaveApplication::create([
            'institute_id' => $emp->institute_id,
            'user_id'      => $emp->id,
            'leave_type'   => $data['leave_type'],
            'from_date'    => $data['from_date'],
            'to_date'      => $data['to_date'],
            'total_days'   => LeaveApplication::calcDays($data['from_date'], $data['to_date']),
            'reason'       => $data['reason'],
            'status'       => 'pending',
        ]);
        return redirect()->route('employee.leaves.index')->with('success', 'Leave application submitted.');
    }

    public function destroy(LeaveApplication $leave)
    {
        abort_if($leave->user_id !== Auth::id(), 403);
        abort_if($leave->status !== 'pending', 403, 'Cannot withdraw a reviewed application.');
        $leave->delete();
        return redirect()->route('employee.leaves.index')->with('success', 'Application withdrawn.');
    }
}
