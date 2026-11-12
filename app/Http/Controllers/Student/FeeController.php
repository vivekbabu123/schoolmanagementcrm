<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\FeeCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FeeController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $fees = FeeCollection::where('student_id', $user->id)
            ->with(['feeStructure', 'payments'])
            ->latest()
            ->paginate(15);

        $summary = [
            'total_billed'  => FeeCollection::where('student_id', $user->id)->sum(DB::raw('amount + fine_amount')),
            'total_paid'    => FeeCollection::where('student_id', $user->id)->sum('paid_amount'),
            'pending_count' => FeeCollection::where('student_id', $user->id)
                                ->whereIn('status', ['pending','partial'])->count(),
            'paid_count'    => FeeCollection::where('student_id', $user->id)
                                ->where('status','paid')->count(),
        ];
        $summary['balance'] = $summary['total_billed'] - $summary['total_paid'];

        return view('student.fees.index', compact('fees','summary','institute','user'));
    }
}
