<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreNoticeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'max:255'],
            'content'         => ['required', 'string'],
            'type'            => ['required', 'in:general,academic,finance,urgent'],
            'target_roles'    => ['nullable', 'array'],
            'target_roles.*'  => ['in:teacher,student,employee,parent'],
            'is_pinned'       => ['boolean'],
            'is_published'    => ['boolean'],
            'expires_at'      => ['nullable', 'date', 'after:today'],
        ];
    }
}
