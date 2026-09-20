<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'institute_name'  => ['required', 'string', 'max:255'],
            'institute_email' => ['required', 'email', 'unique:institutes,email'],
            'institute_phone' => ['nullable', 'string', 'max:20'],
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'email', 'unique:users,email'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'institute_email.unique' => 'An institute with this email already exists.',
            'email.unique'           => 'This email is already registered.',
        ];
    }
}
