<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FeeCollection;
use App\Models\FeePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelFeePaymentAction
{
    // Voids a wrongly-entered installment. The row (and its receipt number)
    // is kept for audit; only the bill's totals change.
    public function execute(FeePayment $payment, string $reason, int $cancelledBy): FeePayment
    {
        return DB::transaction(function () use ($payment, $reason, $cancelledBy) {
            // Same lock as CollectFeePaymentAction, so a cancel and a collect
            // on one bill can't interleave their total recalculations.
            $collection = FeeCollection::withoutGlobalScopes()->lockForUpdate()->findOrFail($payment->fee_collection_id);
            $payment    = FeePayment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->isCancelled()) {
                throw ValidationException::withMessages(['cancel_reason' => "Receipt {$payment->receipt_number} is already cancelled."]);
            }

            $payment->update([
                'cancelled_at'  => now(),
                'cancelled_by'  => $cancelledBy,
                'cancel_reason' => $reason,
            ]);

            $collection->recalculatePaid();

            return $payment;
        });
    }
}
