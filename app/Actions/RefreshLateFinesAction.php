<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FeeCollection;
use Illuminate\Support\Facades\DB;

// Brings late fines on open overdue bills up to date. Run daily by the
// scheduler, and on demand before screens where the exact figure matters
// (defaulters report, a fee structure's bill list).
class RefreshLateFinesAction
{
    // Returns how many bills changed.
    public function execute(?int $instituteId = null, ?int $feeStructureId = null): int
    {
        $changed = 0;

        FeeCollection::withoutGlobalScopes()
            ->whereIn('status', ['pending', 'partial'])
            ->where('fine_waived', false)
            ->whereDate('due_date', '<', today())
            ->whereIn('fee_structure_id', DB::table('fee_structures')
                ->where('late_fine_type', '!=', 'none')
                ->when($instituteId, fn ($q) => $q->where('institute_id', $instituteId))
                ->when($feeStructureId, fn ($q) => $q->where('id', $feeStructureId))
                ->select('id'))
            ->orderBy('id')
            ->chunkById(500, function ($bills) use (&$changed) {
                foreach ($bills as $bill) {
                    DB::transaction(function () use ($bill, &$changed) {
                        $locked = FeeCollection::withoutGlobalScopes()->lockForUpdate()->find($bill->id);
                        if ($locked && $locked->refreshFine()) {
                            $changed++;
                        }
                    });
                }
            });

        return $changed;
    }
}
