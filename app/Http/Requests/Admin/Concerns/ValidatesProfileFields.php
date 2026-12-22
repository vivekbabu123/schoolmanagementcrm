<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Concerns;

use App\Enums\Role;
use App\Support\PersonName;
use Illuminate\Validation\Rule;

// Role-specific details: student admission fields and parents' names,
// teacher subject, employee designation.
trait ValidatesProfileFields
{
    public const DESIGNATIONS = [
        'Accountant', 'Clerk', 'Receptionist', 'Office Assistant', 'Librarian',
        'Lab Assistant', 'Driver', 'Conductor', 'Peon', 'Security Guard', 'Cleaner',
    ];

    public const SUBJECTS = [
        'English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Physics', 'Chemistry',
        'Biology', 'Computer', 'Sanskrit', 'Economics', 'Accountancy', 'Business Studies',
        'History', 'Geography', 'Political Science', 'Physical Education', 'Art', 'Music',
    ];

    protected function profileRules(?string $role, ?int $ignoreUserId = null): array
    {
        $instituteId = $this->user()->institute_id;

        return [
            'designation'   => [$role === Role::Employee->value ? 'required' : 'nullable', 'string', 'max:60'],
            'subject'       => ['nullable', 'string', 'max:100'],
            'admission_no'  => ['nullable', 'string', 'max:30',
                Rule::unique('users', 'admission_no')->where('institute_id', $instituteId)->ignore($ignoreUserId)],
            'roll_no'       => ['nullable', 'string', 'max:10'],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1950-01-01'],
            'gender'        => ['nullable', Rule::in(['male', 'female', 'other'])],
            'father_name'   => ['nullable', 'string', 'max:255'],
            'mother_name'   => ['nullable', 'string', 'max:255'],
            'address'       => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function tidyProfileInput(): void
    {
        $this->merge(collect(['name', 'father_name', 'mother_name'])
            ->filter(fn ($f) => $this->has($f))
            ->mapWithKeys(fn ($f) => [$f => PersonName::tidy($this->input($f))])
            ->all());
    }

    protected function profileAttributes(): array
    {
        return [
            'admission_no'  => 'admission number',
            'roll_no'       => 'roll number',
            'date_of_birth' => 'date of birth',
            'father_name'   => "father's name",
            'mother_name'   => "mother's name",
            'parent_phone'  => "parent's mobile",
        ];
    }
}
