<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FeePayment;
use App\Models\Salary;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// Day-to-day school spending, and the month's cash picture:
// fees collected - salaries paid - expenses = what is left.
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $month = $this->month($request);
        $from  = $month->copy()->startOfMonth();
        $to    = $month->copy()->endOfMonth();
        $instituteId = Auth::user()->institute_id;

        $expenses = Expense::with('creator')->whereBetween('spent_on', [$from, $to])
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->orderByDesc('spent_on')->orderByDesc('id')->get();

        if ($request->boolean('export')) {
            return $this->csv($expenses, $month);
        }

        $allMonth  = $request->filled('category') ? Expense::whereBetween('spent_on', [$from, $to])->get() : $expenses;
        $collected = (float) FeePayment::where('institute_id', $instituteId)->active()->whereBetween('paid_on', [$from, $to])->sum('amount');
        $salaries  = (float) Salary::where('status', 'paid')->whereBetween('paid_date', [$from, $to])->sum('net_salary');
        $spent     = (float) $allMonth->sum('amount');
        $byCategory = $allMonth->groupBy('category')->map(fn ($g) => (float) $g->sum('amount'))->sortDesc();

        // Last 6 months for the small trend
        $trend = collect(range(5, 0))->map(function ($i) use ($month, $instituteId) {
            $m = $month->copy()->subMonthsNoOverflow($i);
            $a = $m->copy()->startOfMonth(); $b = $m->copy()->endOfMonth();

            return [
                'label' => $m->format('M'),
                'in'    => (float) FeePayment::where('institute_id', $instituteId)->active()->whereBetween('paid_on', [$a, $b])->sum('amount'),
                'out'   => (float) Expense::whereBetween('spent_on', [$a, $b])->sum('amount')
                         + (float) Salary::where('status', 'paid')->whereBetween('paid_date', [$a, $b])->sum('net_salary'),
            ];
        });

        return view('admin.expenses.index', compact('expenses', 'month', 'collected', 'salaries', 'spent', 'byCategory', 'trend'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'spent_on'     => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYears(2)->toDateString()],
            'category'     => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'description'  => ['required', 'string', 'max:200'],
            'paid_to'      => ['nullable', 'string', 'max:100'],
            'amount'       => ['required', 'numeric', 'min:1', 'max:9999999'],
            'payment_mode' => ['required', Rule::in(array_keys(Expense::MODES))],
            'bill'         => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $path = $request->file('bill')?->store('expenses/'.Auth::user()->institute_id, 'private');
        unset($data['bill']);
        Expense::create($data + ['bill_path' => $path, 'created_by' => Auth::id()]);

        return redirect()->route('admin.expenses.index', ['month' => Carbon::parse($data['spent_on'])->format('Y-m')])
            ->with('success', '₹'.number_format((float) $data['amount'], 0).' added to the expense book.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->bill_path) {
            Storage::disk('private')->delete($expense->bill_path);
        }
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }

    public function bill(Expense $expense)
    {
        abort_unless($expense->bill_path && Storage::disk('private')->exists($expense->bill_path), 404);

        return Storage::disk('private')->response($expense->bill_path);
    }

    private function month(Request $request): Carbon
    {
        try {
            $m = $request->filled('month') ? Carbon::createFromFormat('Y-m', (string) $request->month)->startOfMonth() : now()->startOfMonth();
        } catch (\Throwable) {
            $m = now()->startOfMonth();
        }

        return $m->greaterThan(now()) ? now()->startOfMonth() : $m;
    }

    private function csv($expenses, Carbon $month)
    {
        $name = 'expenses-'.$month->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($expenses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Category', 'Description', 'Paid to', 'Mode', 'Amount', 'Added by']);
            foreach ($expenses as $e) {
                fputcsv($out, [$e->spent_on->format('d-m-Y'), $e->category, $e->description, $e->paid_to,
                    Expense::MODES[$e->payment_mode] ?? $e->payment_mode, (float) $e->amount, $e->creator?->name]);
            }
            fputcsv($out, ['', '', '', '', 'Total', (float) $expenses->sum('amount'), '']);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
