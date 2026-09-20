<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:255'],
            'subject'          => ['required', 'string', 'max:100'],
            'edu_class_id'     => ['required', 'exists:edu_classes,id'],
            'exam_date'        => ['required', 'date'],
            'start_time'       => ['nullable', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'max_marks'        => ['required', 'numeric', 'min:1'],
            'pass_marks'       => ['required', 'numeric', 'min:0'],
            'instructions'     => ['nullable', 'string'],
        ];
    }
}
