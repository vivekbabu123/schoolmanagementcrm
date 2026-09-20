<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CollectFeeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'paid_amount' => ['required', 'numeric', 'min:0.01'],
            'remarks'     => ['nullable', 'string', 'max:255'],
        ];
    }
}
