<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Http\Requests\Admin\Concerns\ValidatesProfileFields;
use App\Http\Requests\Admin\Concerns\ValidatesStudentPlacement;
use App\Models\EduClass;
use App\Support\LoginId;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    use ValidatesStudentPlacement, ValidatesProfileFields {
        ValidatesStudentPlacement::attributes as placementAttributes;
    }

    // Roles an Admin is allowed to create within their own institute.
    public const CREATABLE_ROLES = [
        Role::Teacher->value,
        Role::Student->value,
        Role::Employee->value,
        Role::Guardian->value,
    ];

    public function rules(): array
    {
        return array_merge([
            'name'     => ['required', 'string', 'max:255'],
            // Optional: students and parents log in with their Login ID or mobile.
            'username' => ['nullable', 'string', LoginId::rule(), Rule::unique('users', 'username')],
            'email'    => ['nullable', 'email', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:20', Phone::rule()],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', Rule::in(self::CREATABLE_ROLES)],
            // A student goes into the same form as their parent: this mobile
            // finds the parent's account, or creates it.
            'parent_phone' => ['nullable', 'string', 'max:20', Phone::rule()],
        ], $this->placementRules(), $this->profileRules($this->input('role')), [
            // Once the school has classes, every new student must be placed in one.
            'edu_class_id' => array_merge($this->placementRules()['edu_class_id'], [
                Rule::requiredIf(fn () => $this->input('role') === Role::Student->value
                    && EduClass::where('institute_id', $this->user()->institute_id)->exists()),
            ]),
        ]);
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
        return [
            fn (Validator $v) => $this->input('role') === Role::Student->value ? $this->checkSectionBelongsToClass($v) : null,
            // Plan limit: students, and staff (teachers + employees). Parents are free.
            function (Validator $v) {
                $institute = $this->user()?->institute;
                $role      = $this->input('role');

                if ($institute && in_array($role, self::CREATABLE_ROLES, true) && $institute->remainingSlots($role) === 0) {
                    $v->errors()->add('role', $institute->planLimitMessage($role));
                }
            },
        ];
    }
}
