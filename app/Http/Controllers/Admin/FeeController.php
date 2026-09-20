<?php
namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\FeeCollection;
use App\Models\FeeStructure;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FeeController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $institute  = $this->institute();
        $structures = FeeStructure::where('institute_id', $institute->id)
                                  ->with('eduClass')
                                  ->withCount('collections')
                                  ->get();
        $classes    = $institute->classes;
        $summary = [
            'total_collected' => FeeCollection::whereHas('feeStructure', fn($q) => $q->where('institute_id', $institute->id))
                                              ->where('status', 'paid')->sum('paid_amount'),
            'total_pending'   => FeeCollection::whereHas('feeStructure', fn($q) => $q->where('institute_id', $institute->id))
                                              ->whereIn('status', ['pending','partial'])->count(),
        ];
        return view('admin.fees.index', compact('institute','structures','classes','summary'));
    }

    public function store(Request $request)
    {
        $institute = $this->institute();
        $data = $request->validate([
            'name'         => ['required','string','max:120'],
            'edu_class_id' => ['nullable','exists:edu_classes,id'],
            'amount'       => ['required','numeric','min:1'],
            'frequency'    => ['required','in:one_time,monthly,quarterly,annually'],
            'due_day'      => ['nullable','integer','min:1','max:28'],
            'description'  => ['nullable','string','max:255'],
        ]);
        $data['institute_id'] = $institute->id;
        $data['due_day']      = $data['due_day'] ?? 10;
        FeeStructure::create($data);
        return back()->with('success', 'Fee structure created successfully.');
    }

    public function show(FeeStructure $fee)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);
        $fee->load('eduClass');
        $collections = FeeCollection::where('fee_structure_id', $fee->id)
                                    ->with('student')
                                    ->latest('due_date')
                                    ->paginate(20);
        $institute = $this->institute();
        return view('admin.fees.show', compact('institute','fee','collections'));
    }

    public function destroy(FeeStructure $fee)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);
        $fee->delete();
        return back()->with('success', 'Fee structure deleted.');
    }

    // Generate fee collections for all students in the class
    public function generate(Request $request, FeeStructure $fee)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);
        $request->validate(['due_date' => ['required','date']]);

        $query = User::where('institute_id', $fee->institute_id)->where('role', Role::Student->value);
        if ($fee->edu_class_id) {
            $query->where('edu_class_id', $fee->edu_class_id);
        }
        $students = $query->get();

        $count = 0;
        foreach ($students as $student) {
            $exists = FeeCollection::where('fee_structure_id', $fee->id)
                                   ->where('student_id', $student->id)
                                   ->where('due_date', $request->due_date)
                                   ->exists();
            if (!$exists) {
                FeeCollection::create([
                    'fee_structure_id' => $fee->id,
                    'student_id'       => $student->id,
                    'amount'           => $fee->amount,
                    'due_date'         => $request->due_date,
                    'status'           => 'pending',
                ]);
                $count++;
            }
        }
        return back()->with('success', "Generated {$count} fee entries for students.");
    }

    // Mark a collection as paid
    public function collect(Request $request, FeeCollection $collection)
    {
        $data = $request->validate([
            'paid_amount' => ['required','numeric','min:0.01'],
            'remarks'     => ['nullable','string','max:255'],
        ]);

        $paid = (float)$data['paid_amount'];
        $status = $paid >= (float)$collection->amount ? 'paid' : 'partial';

        $collection->update([
            'paid_amount'    => $paid,
            'paid_date'      => now()->toDateString(),
            'status'         => $status,
            'remarks'        => $data['remarks'] ?? null,
            'collected_by'   => Auth::id(),
            'receipt_number' => $collection->receipt_number ?? FeeCollection::generateReceiptNumber(),
        ]);

        return back()->with('success', "Payment of ₹{$paid} recorded. Status: " . ucfirst($status));
    }
}
