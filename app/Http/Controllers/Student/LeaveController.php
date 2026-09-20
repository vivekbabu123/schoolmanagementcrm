<?php
namespace App\Http\Controllers\Student;
use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    public function index()
    {
        $student = Auth::user();
        $leaves  = LeaveApplication::where('user_id', $student->id)
            ->with('reviewer')->latest()->paginate(15);
        $pending = LeaveApplication::where('user_id', $student->id)->where('status','pending')->count();
        return view('student.leaves.index', compact('leaves','student','pending'));
    }

    public function store(Request $request)
    {
        $student = Auth::user();
        $data = $request->validate([
            'leave_type' => ['required','in:sick,casual,emergency,other'],
            'from_date'  => ['required','date','after_or_equal:today'],
            'to_date'    => ['required','date','after_or_equal:from_date'],
            'reason'     => ['required','string','max:1000'],
        ]);
        LeaveApplication::create([
            'institute_id' => $student->institute_id,
            'user_id'      => $student->id,
            'leave_type'   => $data['leave_type'],
            'from_date'    => $data['from_date'],
            'to_date'      => $data['to_date'],
            'total_days'   => LeaveApplication::calcDays($data['from_date'], $data['to_date']),
            'reason'       => $data['reason'],
            'status'       => 'pending',
        ]);
        return redirect()->route('student.leaves.index')->with('success', 'Leave application submitted successfully.');
    }

    public function destroy(LeaveApplication $leave)
    {
        abort_if($leave->user_id !== Auth::id(), 403);
        abort_if($leave->status !== 'pending', 403, 'Cannot withdraw a reviewed application.');
        $leave->delete();
        return redirect()->route('student.leaves.index')->with('success', 'Application withdrawn.');
    }
}
