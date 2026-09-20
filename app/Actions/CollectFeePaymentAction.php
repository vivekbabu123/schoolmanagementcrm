<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FeeCollection;

class CollectFeePaymentAction
{
    public function execute(FeeCollection $collection, float $paidAmount, ?string $remarks, int $collectedBy): FeeCollection
    {
        $status = $paidAmount >= (float) $collection->amount ? 'paid' : 'partial';

        $collection->update([
            'paid_amount'    => $paidAmount,
            'paid_date'      => now()->toDateString(),
            'status'         => $status,
            'remarks'        => $remarks,
            'collected_by'   => $collectedBy,
            'receipt_number' => $collection->receipt_number ?? FeeCollection::generateReceiptNumber(),
        ]);

        return $collection->fresh();
    }
}
