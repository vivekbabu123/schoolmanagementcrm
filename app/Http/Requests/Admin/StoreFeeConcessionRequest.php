<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\FeeConcession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFeeConcessionRequest extends FormRequest
{
    public function rules(): array
    {
        $instituteId = $this->user()->institute_id;

        return [
            'student_id'       => ['required', Rule::exists('users', 'id')->where('institute_id', $instituteId)->where('role', Role::Student->value)->whereNull('deleted_at')],
            'fee_structure_id' => ['nullable', Rule::exists('fee_structures', 'id')->where('institute_id', $instituteId)],
            'type'             => ['required', Rule::in(['fixed', 'percent'])],
            'value'            => ['required', 'numeric', 'min:0.01', $this->input('type') === 'percent' ? 'max:100' : 'max:9999999'],
            'reason'           => ['required', Rule::in(FeeConcession::REASONS)],
            'note'             => ['nullable', 'string', 'max:200'],
            'apply_existing'   => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $duplicate = FeeConcession::where('student_id', $this->input('student_id'))
                ->where('fee_structure_id', $this->input('fee_structure_id') ?: null)
                ->exists();

            if ($duplicate) {
                $v->errors()->add('student_id', 'This student already has a concession for that fee. Remove it first to change it.');
            }
        }];
    }

    public function messages(): array
    {
        return ['value.max' => 'A percentage concession cannot be more than 100%.'];
    }
}
