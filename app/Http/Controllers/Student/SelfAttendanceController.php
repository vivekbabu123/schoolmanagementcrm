<?php
namespace App\Http\Controllers\Student;
use App\Http\Controllers\Controller;
use App\Models\SelfAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SelfAttendanceController extends Controller
{
    public function index()
    {
        $user       = Auth::user();
        $markedToday = SelfAttendance::markedToday($user->id);
        $todayRecord = SelfAttendance::todayRecord($user->id);
        $history    = SelfAttendance::where('user_id',$user->id)
            ->latest('date')->limit(30)->get();
        $thisMonth  = SelfAttendance::where('user_id',$user->id)
            ->whereMonth('date',now()->month)->whereYear('date',now()->year)->count();
        // Class attendance marked by the class teacher / admin.
        $classMonth   = \App\Support\StudentAttendance::month($user);
        $classToday   = \App\Support\StudentAttendance::today($user);
        $classRecords = \App\Models\Attendance::withoutGlobalScopes()->where('student_id', $user->id)
            ->latest('date')->limit(10)->get();
        return view('student.attendance.index', compact('user','markedToday','todayRecord','history','thisMonth','classMonth','classToday','classRecords'));
    }

    public function mark(Request $request)
    {
        $user = Auth::user();
        if (SelfAttendance::markedToday($user->id)) {
            return redirect()->route('student.attendance.index')->with('error','Attendance already marked for today.');
        }

        $request->validate(['selfie_data' => ['required','string']]);

        $selfiePath = $this->saveSelfie($request->input('selfie_data'), $user->id);

        SelfAttendance::create([
            'institute_id' => $user->institute_id,
            'user_id'      => $user->id,
            'date'         => now()->toDateString(),
            'check_in_at'  => now()->toTimeString(),
            'selfie_path'  => $selfiePath,
            'status'       => 'present',
            'device_info'  => substr($request->userAgent() ?? '', 0, 200),
        ]);
        return redirect()->route('student.attendance.index')->with('success','Attendance marked successfully!');
    }

    private function saveSelfie(string $data, int $userId): string {
        $data = preg_replace('/^data:image\/\w+;base64,/', '', $data);
        $binary = base64_decode($data);
        $path   = 'selfies/'.$userId.'_'.date('Y-m-d').'_'.time().'.jpg';
        Storage::disk('private')->put($path, $binary);
        return $path;
    }

    public function selfiePreview(SelfAttendance $attendance)
    {
        $this->authorize('view', $attendance);
        abort_if(!$attendance->selfie_path, 404);
        $path = Storage::disk('private')->path($attendance->selfie_path);
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);
        abort_if(!file_exists($path), 404);
        return response()->make(
            file_get_contents($path),
            200,
            ['Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline']
        );
    }
}