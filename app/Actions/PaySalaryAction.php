<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Salary;

class PaySalaryAction
{
    public function execute(Salary $salary, string $paymentMethod, ?string $remarks): Salary
    {
        $salary->update([
            'status'         => 'paid',
            'paid_date'      => now()->toDateString(),
            'payment_method' => $paymentMethod,
            'remarks'        => $remarks,
            'receipt_number' => $salary->receipt_number ?? Salary::generateReceipt(),
        ]);

        return $salary->fresh();
    }
}
