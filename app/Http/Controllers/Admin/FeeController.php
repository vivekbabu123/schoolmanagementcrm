<?php
namespace App\Http\Controllers\Admin;

use App\Actions\CollectFeePaymentAction;
use App\Actions\GenerateFeeCollectionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectFeeRequest;
use App\Http\Requests\Admin\GenerateFeeCollectionsRequest;
use App\Http\Requests\Admin\StoreFeeStructureRequest;
use App\Actions\CancelFeePaymentAction;
use App\Http\Requests\Admin\CancelFeePaymentRequest;
use App\Models\FeeCollection;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Actions\RefreshLateFinesAction;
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
            // Includes money received on partially-paid bills, not just fully-paid ones.
            'total_collected' => FeeCollection::whereHas('feeStructure', fn($q) => $q->where('institute_id', $institute->id))
                                              ->sum('paid_amount'),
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
        FeeStructure::create(array_merge($data, FeeStructure::lateFineAttributes($data)));
        return back()->with('success', 'Fee structure created successfully.');
    }

    public function show(FeeStructure $fee, RefreshLateFinesAction $refreshFines)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);
        $refreshFines->execute($fee->institute_id, $fee->id);
        $fee->load('eduClass');
        $collections = FeeCollection::where('fee_structure_id', $fee->id)
                                    ->with(['student', 'payments'])
                                    ->latest('due_date')
                                    ->paginate(20);
        $institute = $this->institute();
        return view('admin.fees.show', compact('institute','fee','collections'));
    }

    public function destroy(FeeStructure $fee)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);

        // Deleting the structure cascades to its bills and payments - never
        // let that erase money that has actually been received.
        // Includes cancelled payments: their receipt numbers are audit records too.
        if (FeePayment::whereIn('fee_collection_id', $fee->collections()->withoutGlobalScopes()->select('id'))->exists()) {
            return back()->with('error', 'This fee structure already has payments recorded and cannot be deleted, otherwise the payment history would be lost.');
        }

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

        abort_if($collection->feeStructure()->withoutGlobalScopes()->value('institute_id') !== $this->institute()->id, 403);

        $payment    = $action->execute($collection, (float) $data['paid_amount'], $data['payment_mode'], $data['remarks'] ?? null, Auth::id());
        $collection = $payment->collection;

        return back()
            ->with('success', 'Payment of ₹' . number_format((float) $payment->amount, 2) . " recorded (Receipt {$payment->receipt_number}). Status: " . ucfirst($collection->status))
            ->with('whatsapp_receipt', \App\Support\WhatsApp::receipt($payment));
    }

    // Change the late-fine rule. Open bills pick it up immediately; bills
    // already settled keep the fine they were charged.
    public function updateLateFine(Request $request, FeeStructure $fee, RefreshLateFinesAction $refreshFines)
    {
        abort_if($fee->institute_id !== $this->institute()->id, 403);

        $fee->update(FeeStructure::lateFineAttributes($request->validate(FeeStructure::lateFineRules())));

        // Turning fines off must also clear fines already on open bills,
        // which the refresh (limited to fined structures) would skip.
        if (! $fee->hasLateFine()) {
            FeeCollection::withoutGlobalScopes()->where('fee_structure_id', $fee->id)
                ->whereIn('status', ['pending', 'partial'])->where('fine_amount', '>', 0)
                ->get()->each(function ($bill) {
                    DB::transaction(function () use ($bill) {
                        $bill->update(['fine_amount' => 0]);
                        $bill->recalculatePaid();
                    });
                });
        }

        $changed = $refreshFines->execute($fee->institute_id, $fee->id);

        return back()->with('success', "Late fine rule saved: {$fee->lateFineLabel()}." . ($changed ? " {$changed} open bill(s) updated." : ''));
    }

    // Forgive the late fine on one bill (principal's discretion).
    public function waiveFine(FeeCollection $collection)
    {
        abort_if($collection->feeStructure()->withoutGlobalScopes()->value('institute_id') !== $this->institute()->id, 403);

        DB::transaction(function () use ($collection) {
            $bill = FeeCollection::withoutGlobalScopes()->lockForUpdate()->findOrFail($collection->id);
            $bill->update(['fine_waived' => true, 'fine_amount' => 0]);
            $bill->recalculatePaid();
        });

        return back()->with('success', 'Late fine waived for this bill.');
    }

    // Void a wrongly-entered installment (kept on record, stops counting).
    public function cancelPayment(CancelFeePaymentRequest $request, FeePayment $payment, CancelFeePaymentAction $action)
    {
        abort_if($payment->institute_id !== $this->institute()->id, 403);

        $payment = $action->execute($payment, $request->validated()['cancel_reason'], Auth::id());

        return back()->with('success', "Receipt {$payment->receipt_number} (₹" . number_format((float) $payment->amount, 2) . ') cancelled. The bill balance has been updated.');
    }
}
