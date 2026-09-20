<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Salary;
use Illuminate\Support\Facades\Auth;

class SalaryController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $salaries = Salary::where('user_id', $user->id)
            ->latest('year')->latest('month')
            ->paginate(12);

        $summary = [
            'total_paid'    => Salary::where('user_id', $user->id)->where('status','paid')->sum('net_salary'),
            'paid_months'   => Salary::where('user_id', $user->id)->where('status','paid')->count(),
            'pending'       => Salary::where('user_id', $user->id)->where('status','pending')->count(),
            'last_salary'   => Salary::where('user_id', $user->id)->where('status','paid')->latest('paid_date')->first(),
        ];

        return view('employee.salaries.index', compact('salaries','summary','institute','user'));
    }
}
