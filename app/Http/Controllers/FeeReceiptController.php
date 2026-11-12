<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\FeeCollection;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\User;
use App\Support\AmountInWords;

// Printable receipt for one installment, shared by admin, student and guardian.
class FeeReceiptController extends Controller
{
    public function show(FeePayment $payment)
    {
        $this->authorize('view', $payment);

        // Session-scoped models are loaded unscoped so an old receipt still
        // opens while the viewer is switched to another academic session.
        $collection = FeeCollection::withoutGlobalScopes()->findOrFail($payment->fee_collection_id);
        $structure  = FeeStructure::withoutGlobalScopes()->find($collection->fee_structure_id);
        $session    = AcademicSession::find($collection->academic_session_id);
        $student    = User::withTrashed()->with(['eduClass', 'section', 'guardian'])->find($collection->student_id);
        $institute  = $payment->institute;

        // Totals as of this receipt, not as of today, so reprinting an
        // older receipt shows the balance the parent actually had then.
        // Cancelled installments never count, including when this one is.
        $paidTillNow = (float) $collection->payments()->active()->where('id', '<=', $payment->id)->sum('amount');

        return view('fees.receipt', [
            'payment'     => $payment,
            'collection'  => $collection,
            'structure'   => $structure,
            'session'     => $session,
            'student'     => $student,
            'institute'   => $institute,
            'paidTillNow' => $paidTillNow,
            // Uses the bill's current fine; if the bill is still open the fine
            // may have grown since this receipt was first printed.
            'balance'     => max(0, $collection->payable() - $paidTillNow),
            'inWords'     => AmountInWords::rupees((float) $payment->amount),
        ]);
    }
}
