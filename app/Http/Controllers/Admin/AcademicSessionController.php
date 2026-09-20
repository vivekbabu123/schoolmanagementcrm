<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAcademicSessionRequest;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\Auth;

class AcademicSessionController extends Controller
{
    public function index()
    {
        $institute = Auth::user()->institute;

        $sessions = AcademicSession::where('institute_id', $institute->id)
            ->orderByDesc('start_date')->get();

        return view('admin.academic-sessions.index', compact('institute', 'sessions'));
    }

    public function store(StoreAcademicSessionRequest $request)
    {
        AcademicSession::create([
            'institute_id' => Auth::user()->institute_id,
            'label'        => $request->label,
            'start_date'   => $request->start_date,
            'end_date'     => $request->end_date,
            'is_current'   => false,
        ]);

        return redirect()->route('admin.academic-sessions.index')
            ->with('success', "Session \"{$request->label}\" created. It won't be used for new records until it's promoted to current.");
    }

    // Changes which session's data this browser session is *viewing* (reports/
    // history only) - it does not affect where new records get created.
    public function switch(AcademicSession $academicSession)
    {
        abort_if($academicSession->institute_id !== Auth::user()->institute_id, 403);

        session(['viewing_academic_session_id' => $academicSession->id]);

        return back()->with('success', "Now viewing {$academicSession->label}.");
    }

    public function reset()
    {
        session()->forget('viewing_academic_session_id');

        return back()->with('success', 'Back to viewing the current session.');
    }
}
