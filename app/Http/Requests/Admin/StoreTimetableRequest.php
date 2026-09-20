<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTimetableRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'edu_class_id'  => ['required', 'exists:edu_classes,id'],
            'section_id'    => ['nullable', 'exists:sections,id'],
            'day_of_week'   => ['required', 'in:monday,tuesday,wednesday,thursday,friday,saturday'],
            'period_number' => ['required', 'integer', 'min:1', 'max:10'],
            'subject'       => ['required', 'string', 'max:100'],
            'teacher_id'    => ['nullable', 'exists:users,id'],
            'start_time'    => ['nullable', 'date_format:H:i'],
            'end_time'      => ['nullable', 'date_format:H:i', 'after:start_time'],
            'room'          => ['nullable', 'string', 'max:50'],
        ];
    }
}
