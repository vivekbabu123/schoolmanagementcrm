<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class GenerateSalaryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'month'        => ['required', 'integer', 'min:1', 'max:12'],
            'year'         => ['required', 'integer', 'min:2020', 'max:2099'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowances'   => ['nullable', 'numeric', 'min:0'],
            'deductions'   => ['nullable', 'numeric', 'min:0'],
            'role'         => ['nullable', 'in:teacher,employee'],
        ];
    }
}
