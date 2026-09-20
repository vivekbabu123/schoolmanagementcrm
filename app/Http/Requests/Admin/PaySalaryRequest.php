<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PaySalaryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:cash,bank_transfer,cheque'],
            'remarks'        => ['nullable', 'string', 'max:255'],
        ];
    }
}
