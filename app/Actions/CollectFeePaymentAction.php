<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AcademicSession;
use App\Models\FeeCollection;
use App\Models\Institute;
use App\Models\FeePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectFeePaymentAction
{
    // Records one installment and re-derives the bill's cached totals from
    // the payment rows. The row lock stops two staff collecting against the
    // same bill at once from both passing the balance check.
    public function execute(FeeCollection $collection, float $amount, string $mode, ?string $remarks, int $collectedBy): FeePayment
    {
        return DB::transaction(function () use ($collection, $amount, $mode, $remarks, $collectedBy) {
            $collection = FeeCollection::withoutGlobalScopes()->lockForUpdate()->findOrFail($collection->id);

            $balance = round((float) $collection->amount - (float) $collection->paid_amount, 2);

            if ($collection->status === 'waived' || $balance <= 0) {
                throw ValidationException::withMessages(['paid_amount' => 'This fee is already fully settled.']);
            }

            if (round($amount, 2) > $balance) {
                throw ValidationException::withMessages(['paid_amount' => 'Amount ₹' . number_format($amount, 2) . ' is more than the balance due (₹' . number_format($balance, 2) . ').']);
            }

            $institute = Institute::findOrFail($collection->feeStructure()->withoutGlobalScopes()->value('institute_id'));

            $payment = FeePayment::create([
                'institute_id'      => $institute->id,
                'fee_collection_id' => $collection->id,
                'amount'            => $amount,
                'paid_on'           => now()->toDateString(),
                'payment_mode'      => $mode,
                'receipt_number'    => FeePayment::nextReceiptNumber($institute, $this->sessionLabel($collection)),
                'remarks'           => $remarks,
                'collected_by'      => $collectedBy,
            ]);

            $paid = (float) $collection->payments()->sum('amount');

            // paid_date/receipt_number/collected_by mirror the latest
            // installment so existing student/guardian views keep working.
            $collection->update([
                'paid_amount'    => $paid,
                'status'         => $paid >= (float) $collection->amount ? 'paid' : 'partial',
                'paid_date'      => $payment->paid_on,
                'receipt_number' => $payment->receipt_number,
                'remarks'        => $remarks,
                'collected_by'   => $collectedBy,
            ]);

            return $payment;
        });
    }

    // The bill's academic session label; legacy bills without one fall back
    // to the current April-March financial year (e.g. "2026-27").
    private function sessionLabel(FeeCollection $collection): string
    {
        $label = $collection->academic_session_id
            ? AcademicSession::whereKey($collection->academic_session_id)->value('label')
            : null;

        if ($label) {
            return $label;
        }

        $start = now()->month >= 4 ? now()->year : now()->year - 1;

        return $start . '-' . substr((string) ($start + 1), -2);
    }
}
