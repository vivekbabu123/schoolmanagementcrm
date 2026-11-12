<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\FeeStructure;
use Illuminate\Foundation\Http\FormRequest;

class StoreFeeStructureRequest extends FormRequest
{
    public function rules(): array
    {
        return array_merge([
            'name'         => ['required', 'string', 'max:120'],
            'edu_class_id' => ['nullable', 'exists:edu_classes,id'],
            'amount'       => ['required', 'numeric', 'min:1'],
            'frequency'    => ['required', 'in:one_time,monthly,quarterly,annually'],
            'due_day'      => ['nullable', 'integer', 'min:1', 'max:28'],
            'description'  => ['nullable', 'string', 'max:255'],
        ], FeeStructure::lateFineRules());
    }
}
