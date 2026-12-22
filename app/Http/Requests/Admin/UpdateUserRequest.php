<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesProfileFields;
use App\Http\Requests\Admin\Concerns\ValidatesStudentPlacement;
use App\Support\LoginId;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    use ValidatesStudentPlacement, ValidatesProfileFields {
        ValidatesStudentPlacement::attributes as placementAttributes;
    }

    public function rules(): array
    {
        return array_merge([
            'name'  => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', LoginId::rule(), Rule::unique('users', 'username')->ignore($this->route('user'))],
            'email'    => ['nullable', 'email', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'phone' => ['nullable', 'string', 'max:20', Phone::rule()],
        ], $this->placementRules(), $this->profileRules($this->route('user')->role->value, $this->route('user')->id));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => LoginId::normalize($this->input('username'))]);
        $this->tidyProfileInput();
    }

    public function attributes(): array
    {
        return array_merge($this->placementAttributes(), $this->profileAttributes(), ['username' => 'Login ID']);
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
