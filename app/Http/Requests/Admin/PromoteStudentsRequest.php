<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PromoteStudentsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'academic_session_id' => ['required', 'exists:academic_sessions,id'],
            'student_ids'          => ['required', 'array', 'min:1'],
            'student_ids.*'        => ['integer', 'exists:users,id'],
            'target_edu_class_id'  => ['required', 'exists:edu_classes,id'],
            'target_section_id'    => ['nullable', 'exists:sections,id'],
        ];
    }
}
