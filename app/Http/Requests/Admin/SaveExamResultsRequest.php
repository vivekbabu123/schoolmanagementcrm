<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveExamResultsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'marks'   => ['required', 'array'],
            'marks.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
