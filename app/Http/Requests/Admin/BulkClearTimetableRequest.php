<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BulkClearTimetableRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'edu_class_id' => ['required', 'exists:edu_classes,id'],
            'section_id'   => ['nullable', 'exists:sections,id'],
        ];
    }
}
