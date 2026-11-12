<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FeeCollection;
use App\Models\FeeConcession;
use Illuminate\Support\Facades\DB;

// Re-prices a student's still-open (pending/partial) bills with a newly
// added concession - schools often grant one mid-session.
class ApplyConcessionToBillsAction
{
    // Returns how many bills were re-priced.
    public function execute(FeeConcession $concession): int
    {
        return DB::transaction(function () use ($concession) {
            $bills = FeeCollection::withoutGlobalScopes()
                ->where('student_id', $concession->student_id)
                ->whereIn('status', ['pending', 'partial'])
                ->whereHas('feeStructure', fn ($q) => $q->withoutGlobalScopes()->where('institute_id', $concession->institute_id))
                ->when($concession->fee_structure_id, fn ($q) => $q->where('fee_structure_id', $concession->fee_structure_id))
                // An "all fees" concession must not override a structure-specific one.
                ->when(! $concession->fee_structure_id, fn ($q) => $q->whereNotIn('fee_structure_id',
                    FeeConcession::withoutGlobalScopes()->where('student_id', $concession->student_id)->whereNotNull('fee_structure_id')->select('fee_structure_id')))
                ->lockForUpdate()
                ->get();

            foreach ($bills as $bill) {
                $gross = $bill->grossAmount();
                // Never price the fee below what has already been paid
                // towards it (payments cover the late fine first).
                $paidTowardsFee = max(0, (float) $bill->paid_amount - (float) $bill->fine_amount);
                $net = max(round($gross - $concession->discountOn($gross), 2), $paidTowardsFee);

                $bill->update(['amount' => $net, 'concession_amount' => round($gross - $net, 2)]);
                $bill->recalculatePaid();
            }

            return $bills->count();
        });
    }
}
