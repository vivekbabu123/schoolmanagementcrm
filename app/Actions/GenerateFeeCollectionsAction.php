<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Role;
use App\Models\FeeCollection;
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

        $count = 0;
        foreach ($query->get() as $student) {
            $exists = FeeCollection::where('fee_structure_id', $fee->id)
                ->where('student_id', $student->id)
                ->where('due_date', $dueDate)
                ->exists();

            if ($exists) {
                continue;
            }

            FeeCollection::create([
                'academic_session_id' => $fee->academic_session_id,
                'fee_structure_id'    => $fee->id,
                'student_id'          => $student->id,
                'amount'              => $fee->amount,
                'due_date'            => $dueDate,
                'status'              => 'pending',
            ]);
            $count++;
        }

        return $count;
    }
}
