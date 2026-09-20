<?php

declare(strict_types=1);

namespace App\Http\Requests\SuperAdmin;

use App\Enums\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstituteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'   => ['required', 'string', 'max:255'],
            'email'  => ['required', 'email', Rule::unique('institutes', 'email')->ignore($this->route('institute'))],
            'phone'  => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::enum(Status::class)],
        ];
    }
}
