<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    // Roles an Admin is allowed to create within their own institute.
    public const CREATABLE_ROLES = [
        Role::Teacher->value,
        Role::Student->value,
        Role::Employee->value,
        Role::Guardian->value,
    ];

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'unique:users,email'],
            'phone'        => ['nullable', 'string', 'max:20', Phone::rule()],
            'password'     => ['required', 'string', 'min:8'],
            'role'         => ['required', Rule::in(self::CREATABLE_ROLES)],
            'edu_class_id' => ['nullable', 'exists:edu_classes,id'],
            'section_id'   => ['nullable', 'exists:sections,id'],
            'guardian_id'  => ['nullable', 'exists:users,id'],
        ];
    }
}
