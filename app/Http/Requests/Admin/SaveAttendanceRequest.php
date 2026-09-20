<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveAttendanceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'edu_class_id' => ['required', 'exists:edu_classes,id'],
            'section_id'   => ['nullable', 'exists:sections,id'],
            'date'         => ['required', 'date', 'before_or_equal:today'],
            'attendance'   => ['required', 'array'],
            'attendance.*' => ['in:present,absent,late,excused'],
        ];
    }
}
