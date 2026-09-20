<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreAcademicSessionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'label' => [
                'required', 'string', 'max:20',
                Rule::unique('academic_sessions', 'label')
                    ->where('institute_id', Auth::user()->institute_id),
            ],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after:start_date'],
        ];
    }
}
