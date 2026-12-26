<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CollectFeePaymentAction;
use App\Models\FeeCollection;
use App\Models\FeePaymentRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// "I paid by UPI": a student or parent sends the UTR number of a payment
// to the school's UPI ID; the admin checks the bank app and approves it,
// which records the payment and its receipt in the normal way.
class FeeUpiController extends Controller
{
    // student.fees.upi / guardian.child.fees.upi
    public function submit(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'fee_collection_id' => ['required', 'integer'],
            'amount'     => ['required', 'numeric', 'min:1'],
            'utr'        => ['required', 'string', 'regex:/^[A-Za-z0-9]{10,22}$/'],
            'screenshot' => ['nullable', 'image', 'max:3072'],
        ], [
            'utr.regex' => 'Enter the 12-digit UTR / UPI reference number from your payment app.',
        ], ['utr' => 'UTR number']);

        $bill = FeeCollection::withoutGlobalScopes()->findOrFail($data['fee_collection_id']);
        abort_unless($this->billBelongsTo($bill, $user), 403);

        $utr = strtoupper($data['utr']);
        if ($bill->balance() <= 0) {
            throw ValidationException::withMessages(['amount' => 'This fee is already paid.']);
        }
        if ((float) $data['amount'] > round($bill->balance(), 2)) {
            throw ValidationException::withMessages(['amount' => 'Amount is more than the balance due (₹'.number_format($bill->balance(), 0).').']);
        }
        if (FeePaymentRequest::where('fee_collection_id', $bill->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['utr' => 'A payment for this fee is already waiting for the school to verify.']);
        }
        if (FeePaymentRequest::where('institute_id', $user->institute_id)->where('utr', $utr)->exists()) {
            throw ValidationException::withMessages(['utr' => 'This UTR number has already been submitted.']);
        }

        FeePaymentRequest::create([
            'institute_id'      => $user->institute_id,
            'fee_collection_id' => $bill->id,
            'submitted_by'      => $user->id,
            'amount'            => $data['amount'],
            'utr'               => $utr,
            'screenshot_path'   => $request->file('screenshot')?->store('upi/'.$user->institute_id, 'private'),
            'status'            => 'pending',
        ]);

        return back()->with('success', 'Thank you! Your UPI payment of ₹'.number_format((float) $data['amount'], 0).' has been sent to the school. The receipt will appear here once they verify it.');
    }

    // admin.fees.upi.index
    public function index()
    {
        $requests = FeePaymentRequest::with(['collection.student.eduClass', 'collection.student.section', 'collection.feeStructure', 'submitter', 'reviewer'])
            ->orderByRaw("status = 'pending' desc")->latest()->paginate(30);

        return view('admin.fees.upi', compact('requests'));
    }

    public function approve(FeePaymentRequest $upiRequest, CollectFeePaymentAction $collect)
    {
        abort_unless($upiRequest->status === 'pending', 422);

        DB::transaction(function () use ($upiRequest, $collect) {
            $bill    = $upiRequest->collection;
            $amount  = min((float) $upiRequest->amount, round($bill->fresh()->balance(), 2));
            $payment = $collect->execute($bill, $amount, 'upi', 'UPI UTR '.$upiRequest->utr, Auth::id());

            $upiRequest->update([
                'status' => 'approved', 'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'fee_payment_id' => $payment->id,
            ]);
        });

        $payment = $upiRequest->fresh()->fee_payment_id ? \App\Models\FeePayment::find($upiRequest->fresh()->fee_payment_id) : null;

        return back()
            ->with('success', 'UPI payment approved and receipt created.')
            ->with('whatsapp_receipt', $payment ? \App\Support\WhatsApp::receipt($payment) : null);
    }

    public function reject(Request $request, FeePaymentRequest $upiRequest)
    {
        abort_unless($upiRequest->status === 'pending', 422);
        $note = $request->validate(['review_note' => ['nullable', 'string', 'max:200']])['review_note'] ?? null;

        $upiRequest->update([
            'status' => 'rejected', 'review_note' => $note ?: 'Payment not found in the school account.',
            'reviewed_by' => Auth::id(), 'reviewed_at' => now(),
        ]);

        return back()->with('success', 'UPI payment marked as not received.');
    }

    public function screenshot(FeePaymentRequest $upiRequest)
    {
        abort_unless($upiRequest->screenshot_path && Storage::disk('private')->exists($upiRequest->screenshot_path), 404);

        return Storage::disk('private')->response($upiRequest->screenshot_path);
    }

    private function billBelongsTo(FeeCollection $bill, User $user): bool
    {
        $student = User::withoutGlobalScopes()->find($bill->student_id);
        if (! $student || (int) $student->institute_id !== (int) $user->institute_id) {
            return false;
        }

        return $user->isStudent()
            ? (int) $student->id === (int) $user->id
            : $user->isGuardian() && (int) $student->guardian_id === (int) $user->id;
    }
}
