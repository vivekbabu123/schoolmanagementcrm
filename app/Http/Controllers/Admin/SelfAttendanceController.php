<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\SelfAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SelfAttendanceController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index(Request $request)
    {
        $institute = $this->institute();
        $date      = $request->get('date', now()->toDateString());
        $role      = $request->get('role', '');

        $records = SelfAttendance::where('institute_id',$institute->id)
            ->where('date',$date)
            ->when($role, fn($q) => $q->whereHas('user', fn($u) => $u->where('role',$role)))
            ->with('user')
            ->latest('check_in_at')
            ->paginate(30);

        $todayTotal = SelfAttendance::where('institute_id',$institute->id)
            ->where('date',now()->toDateString())->count();

        return view('admin.self_attendance.index', compact('records','date','role','todayTotal','institute'));
    }

    public function selfie(SelfAttendance $attendance)
    {
        abort_if($attendance->institute_id !== $this->institute()->id, 403);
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