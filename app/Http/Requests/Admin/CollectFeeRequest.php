<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\FeePayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectFeeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'paid_amount'  => ['required', 'numeric', 'min:0.01'],
            'payment_mode' => ['required', Rule::in(array_keys(FeePayment::MODES))],
            'remarks'      => ['nullable', 'string', 'max:255'],
        ];
    }
}
