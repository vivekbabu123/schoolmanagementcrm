<?php
namespace App\Http\Controllers\Admin;

use App\Actions\GenerateSalariesAction;
use App\Actions\PaySalaryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GenerateSalaryRequest;
use App\Http\Requests\Admin\PaySalaryRequest;
use App\Models\Salary;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalaryController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index(Request $request)
    {
        $institute = $this->institute();
        $month = (int)($request->month ?? now()->month);
        $year  = (int)($request->year  ?? now()->year);

        $salaries = Salary::where('institute_id', $institute->id)
            ->where('month', $month)->where('year', $year)
            ->with('user')
            ->latest()->get();

        $staff = User::where('institute_id', $institute->id)
            ->whereIn('role', ['teacher','employee'])
            ->orderBy('name')->get();

        $totalPaid    = $salaries->where('status','paid')->sum('net_salary');
        $totalPending = $salaries->where('status','pending')->sum('net_salary');

        return view('admin.salaries.index', compact(
            'salaries','staff','month','year','totalPaid','totalPending','institute'
        ));
    }

    public function generate(GenerateSalaryRequest $request, GenerateSalariesAction $action)
    {
        $institute = $this->institute();
        $data      = $request->validated();

        $generated = $action->execute($institute, $data, Auth::id());

        return redirect()->route('admin.salaries.index', [
            'month' => $data['month'], 'year' => $data['year']
        ])->with('success', "$generated salary record(s) generated.");
    }

    public function pay(PaySalaryRequest $request, Salary $salary, PaySalaryAction $action)
    {
        abort_if($salary->institute_id !== $this->institute()->id, 403);

        $data   = $request->validated();
        $salary = $action->execute($salary, $data['payment_method'], $data['remarks'] ?? null);

        return back()->with('success', "Salary marked as paid. Receipt: {$salary->receipt_number}");
    }

    public function destroy(Salary $salary)
    {
        abort_if($salary->institute_id !== $this->institute()->id, 403);
        $salary->delete();
        return back()->with('success', 'Salary record deleted.');
    }
}