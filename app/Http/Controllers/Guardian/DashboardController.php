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

        // Per-child "today" status and month % for each child card.
        $attendance = $children->mapWithKeys(fn ($ch) => [$ch->id => [
            'today' => \App\Support\StudentAttendance::today($ch),
            'month' => \App\Support\StudentAttendance::month($ch),
        ]]);

        $childStats = null;
        if ($child) {
            $m = $attendance[$child->id]['month'];

            $childStats = [
                'attendance_month' => $m['attended'],
                'attendance_pct'   => $m['pct'],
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

        $homework = \App\Support\Modules::allowedFor($user, 'homework')
            ? $children->mapWithKeys(fn ($ch) => [$ch->id => \App\Models\Homework::forStudent($ch)
                ->where(fn ($q) => $q->whereDate('assigned_on', today())
                    ->orWhereBetween('due_date', [today()->toDateString(), today()->addDay()->toDateString()]))
                ->orderBy('subject')->get()])
            : collect();

        return view('guardian.dashboard', compact('homework', 'user','institute','children','child','childStats','notices','attendance'));
    }
}
