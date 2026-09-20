<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function generate(Request $request)
    {
        $institute = $this->institute();
        $data = $request->validate([
            'month'        => ['required','integer','min:1','max:12'],
            'year'         => ['required','integer','min:2020','max:2099'],
            'basic_salary' => ['required','numeric','min:0'],
            'allowances'   => ['nullable','numeric','min:0'],
            'deductions'   => ['nullable','numeric','min:0'],
            'role'         => ['nullable','in:teacher,employee'],
        ]);

        $query = User::where('institute_id', $institute->id)
            ->whereIn('role', ['teacher','employee']);
        if (!empty($data['role'])) $query->where('role', $data['role']);
        $staff = $query->get();

        $generated = 0;
        foreach ($staff as $user) {
            $exists = Salary::where('user_id',$user->id)
                ->where('month',$data['month'])->where('year',$data['year'])->exists();
            if ($exists) continue;

            $basic = (float)$data['basic_salary'];
            $allow = (float)($data['allowances'] ?? 0);
            $deduct= (float)($data['deductions'] ?? 0);

            Salary::create([
                'institute_id'  => $institute->id,
                'user_id'       => $user->id,
                'month'         => $data['month'],
                'year'          => $data['year'],
                'basic_salary'  => $basic,
                'allowances'    => $allow,
                'deductions'    => $deduct,
                'net_salary'    => $basic + $allow - $deduct,
                'status'        => 'pending',
                'generated_by'  => Auth::id(),
            ]);
            $generated++;
        }

        return redirect()->route('admin.salaries.index', [
            'month' => $data['month'], 'year' => $data['year']
        ])->with('success', "$generated salary record(s) generated.");
    }

    public function pay(Request $request, Salary $salary)
    {
        abort_if($salary->institute_id !== $this->institute()->id, 403);

        $data = $request->validate([
            'payment_method' => ['required','in:cash,bank_transfer,cheque'],
            'remarks'        => ['nullable','string','max:255'],
        ]);

        $salary->update([
            'status'         => 'paid',
            'paid_date'      => now()->toDateString(),
            'payment_method' => $data['payment_method'],
            'remarks'        => $data['remarks'] ?? null,
            'receipt_number' => $salary->receipt_number ?? Salary::generateReceipt(),
        ]);

        return back()->with('success', "Salary marked as paid. Receipt: {$salary->receipt_number}");
    }

    public function destroy(Salary $salary)
    {
        abort_if($salary->institute_id !== $this->institute()->id, 403);
        $salary->delete();
        return back()->with('success', 'Salary record deleted.');
    }
}