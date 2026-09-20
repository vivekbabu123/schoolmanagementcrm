<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReviewLeaveRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'action'           => ['required', 'in:approved,rejected'],
            'reviewer_remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
