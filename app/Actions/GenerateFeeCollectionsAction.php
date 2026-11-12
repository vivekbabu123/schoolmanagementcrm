<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Role;
use App\Models\FeeCollection;
use App\Models\FeeConcession;
use App\Models\FeeStructure;
use App\Models\User;

class GenerateFeeCollectionsAction
{
    public function execute(FeeStructure $fee, string $dueDate): int
    {
        $query = User::where('institute_id', $fee->institute_id)->where('role', Role::Student->value);

        if ($fee->edu_class_id) {
            $query->where('edu_class_id', $fee->edu_class_id);
        }

        $concessions = FeeConcession::applicableFor($fee);
        $gross       = (float) $fee->amount;

        $count = 0;
        foreach ($query->get() as $student) {
            $exists = FeeCollection::where('fee_structure_id', $fee->id)
                ->where('student_id', $student->id)
                ->where('due_date', $dueDate)
                ->exists();

            if ($exists) {
                continue;
            }

            $discount = isset($concessions[$student->id]) ? $concessions[$student->id]->discountOn($gross) : 0.0;
            $net      = round($gross - $discount, 2);

            FeeCollection::create([
                'academic_session_id' => $fee->academic_session_id,
                'fee_structure_id'    => $fee->id,
                'student_id'          => $student->id,
                'amount'              => $net,
                'concession_amount'   => $discount,
                'due_date'            => $dueDate,
                // A 100% concession (e.g. RTE) leaves nothing to collect.
                'status'              => $net <= 0 ? 'waived' : 'pending',
            ]);
            $count++;
        }

        return $count;
    }
}
