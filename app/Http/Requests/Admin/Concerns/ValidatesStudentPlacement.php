<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Concerns;

use App\Enums\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Class / section / guardian rules for a student, shared by the create and
// edit forms. Every id must belong to the admin's own institute (a bare
// `exists` let an admin attach another school's parent or class by id),
// and the section must belong to the chosen class.
trait ValidatesStudentPlacement
{
    protected function placementRules(): array
    {
        $instituteId = $this->user()->institute_id;

        return [
            'edu_class_id' => ['nullable', Rule::exists('edu_classes', 'id')->where('institute_id', $instituteId)],
            'section_id'   => ['nullable', 'exists:sections,id'],
            'guardian_id'  => ['nullable', Rule::exists('users', 'id')
                ->where('institute_id', $instituteId)
                ->where('role', Role::Guardian->value)
                ->whereNull('deleted_at')],
        ];
    }

    // Human names in error messages ("The selected parent is invalid").
    public function attributes(): array
    {
        return ['edu_class_id' => 'class', 'section_id' => 'section', 'guardian_id' => 'parent'];
    }

    protected function checkSectionBelongsToClass(Validator $v): void
    {
        $sectionId = $this->input('section_id');

        if (! $sectionId || $v->errors()->has('section_id') || $v->errors()->has('edu_class_id')) {
            return;
        }

        $classId = $this->input('edu_class_id');
        $owner   = DB::table('sections')->where('id', $sectionId)->value('edu_class_id');

        if (! $classId || (int) $owner !== (int) $classId) {
            $v->errors()->add('section_id', 'The selected section does not belong to the selected class.');
        }
    }
}
