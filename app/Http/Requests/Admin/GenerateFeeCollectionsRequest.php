<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class GenerateFeeCollectionsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'due_date' => ['required', 'date'],
        ];
    }
}
