<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Role;
use App\Models\Institute;
use App\Models\Salary;
use App\Models\User;

class GenerateSalariesAction
{
    public function execute(Institute $institute, array $data, int $generatedBy): int
    {
        $query = User::where('institute_id', $institute->id)
            ->whereIn('role', [Role::Teacher->value, Role::Employee->value]);

        if (!empty($data['role'])) {
            $query->where('role', $data['role']);
        }

        $generated = 0;
        foreach ($query->get() as $user) {
            $exists = Salary::where('user_id', $user->id)
                ->where('month', $data['month'])
                ->where('year', $data['year'])
                ->exists();

            if ($exists) {
                continue;
            }

            $basic  = (float) $data['basic_salary'];
            $allow  = (float) ($data['allowances'] ?? 0);
            $deduct = (float) ($data['deductions'] ?? 0);

            Salary::create([
                'institute_id' => $institute->id,
                'user_id'      => $user->id,
                'month'        => $data['month'],
                'year'         => $data['year'],
                'basic_salary' => $basic,
                'allowances'   => $allow,
                'deductions'   => $deduct,
                'net_salary'   => $basic + $allow - $deduct,
                'status'       => 'pending',
                'generated_by' => $generatedBy,
            ]);
            $generated++;
        }

        return $generated;
    }
}
