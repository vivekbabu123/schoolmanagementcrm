<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesStudentPlacement;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    use ValidatesStudentPlacement;

    public function rules(): array
    {
        return array_merge([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'phone' => ['nullable', 'string', 'max:20', Phone::rule()],
        ], $this->placementRules());
    }

    public function after(): array
    {
        return [function (Validator $v) {
            $user = $this->route('user');

            if (! $user->isStudent()) {
                return;
            }

            $this->checkSectionBelongsToClass($v);

            // A placed student can be moved to another class, but not left
            // class-less (that would orphan their current enrollment).
            if ($user->edu_class_id && ! $this->filled('edu_class_id')) {
                $v->errors()->add('edu_class_id', "A student's class can be changed but not removed.");
            }
        }];
    }
}
