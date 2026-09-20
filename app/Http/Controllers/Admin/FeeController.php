<?php
namespace App\Http\Controllers\Admin;

use App\Actions\CollectFeePaymentAction;
use App\Actions\GenerateFeeCollectionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectFeeRequest;
use App\Http\Requests\Admin\GenerateFeeCollectionsRequest;
use App\Http\Requests\Admin\StoreFeeStructureRequest;
use App\Models\FeeCollection;
use App\Models\FeeStructure;
use Illuminate\Support\Facades\Auth;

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

    public function store(StoreFeeStructureRequest $request)
    {
        $institute = $this->institute();
        $data = $request->validated();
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
    public function generate(GenerateFeeCollectionsRequest $request, FeeStructure $fee, GenerateFeeCollectionsAction $action)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);

        $count = $action->execute($fee, $request->validated()['due_date']);

        return back()->with('success', "Generated {$count} fee entries for students.");
    }

    // Mark a collection as paid
    public function collect(CollectFeeRequest $request, FeeCollection $collection, CollectFeePaymentAction $action)
    {
        $data = $request->validated();

        $collection = $action->execute($collection, (float) $data['paid_amount'], $data['remarks'] ?? null, Auth::id());

        return back()->with('success', "Payment of ₹{$collection->paid_amount} recorded. Status: " . ucfirst($collection->status));
    }
}
