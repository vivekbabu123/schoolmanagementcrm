<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Http\Requests\Admin\Concerns\ValidatesStudentPlacement;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    use ValidatesStudentPlacement;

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
            'email'    => ['required', 'email', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:20', Phone::rule()],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', Rule::in(self::CREATABLE_ROLES)],
        ], $this->placementRules());
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->input('role') === Role::Student->value ? $this->checkSectionBelongsToClass($v) : null];
    }
}
