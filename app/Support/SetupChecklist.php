<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Role;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\FeeStructure;
use App\Models\Institute;
use App\Models\Section;
use App\Models\Timetable;
use App\Models\User;

// The admin dashboard's "Getting started" steps, in the order a school
// sets itself up (the same order as the numbered sidebar groups).
class SetupChecklist
{
    /** @return list<array{key:string,title:string,hint:string,done:bool,url:string,cta:string,icon:string}> */
    public static function for(Institute $institute): array
    {
        $id      = $institute->id;
        $users   = fn (Role $role) => User::where('institute_id', $id)->where('role', $role->value)->exists();
        $classes = EduClass::where('institute_id', $id)->pluck('id');

        $steps = [
            [
                'key' => 'profile', 'icon' => 'bi-building-gear',
                'title' => 'Add school details & logo', 'cta' => 'Open profile',
                'hint'  => 'Logo, address and bank account - printed on every fee receipt.',
                'done'  => (bool) ($institute->logo && $institute->address),
                'url'   => route('admin.school.edit'),
            ],
            [
                'key' => 'session', 'icon' => 'bi-calendar-range',
                'title' => 'Set the academic year', 'cta' => 'Open sessions',
                'hint'  => 'E.g. 2026-27. Attendance, exams and fees are kept per year.',
                'done'  => AcademicSession::currentFor($id) !== null,
                'url'   => route('admin.academic-sessions.index'),
            ],
            [
                'key' => 'classes', 'icon' => 'bi-collection',
                'title' => 'Create classes & sections', 'cta' => 'Create classes',
                'hint'  => 'Nursery to 12, with sections A, B... Every student is placed in one.',
                'done'  => $classes->isNotEmpty(),
                'url'   => route('admin.classes.index'),
            ],
            [
                'key' => 'teachers', 'icon' => 'bi-person-workspace',
                'title' => 'Add your teachers', 'cta' => 'Add teacher',
                'hint'  => 'With their subject. Each gets a Login ID automatically.',
                'done'  => $users(Role::Teacher),
                'url'   => route('admin.users.index', ['role' => 'teacher', 'add' => 1]),
            ],
            [
                'key' => 'class_teachers', 'icon' => 'bi-person-check',
                'title' => 'Assign class teachers', 'cta' => 'Assign',
                'hint'  => 'The class teacher takes daily attendance for their class.',
                'done'  => $classes->isNotEmpty() && (
                    EduClass::whereIn('id', $classes)->whereNotNull('class_teacher_id')->exists()
                    || Section::whereIn('edu_class_id', $classes)->whereNotNull('class_teacher_id')->exists()),
                'url'   => route('admin.classes.index'),
            ],
            [
                'key' => 'students', 'icon' => 'bi-mortarboard',
                'title' => 'Admit students', 'cta' => 'Add student',
                'hint'  => "Parents' logins are created from the same form.",
                'done'  => $users(Role::Student),
                'url'   => route('admin.users.index', ['role' => 'student', 'add' => 1]),
            ],
        ];

        if (Modules::availableTo($institute, 'timetable')) {
            $steps[] = [
                'key' => 'timetable', 'icon' => 'bi-calendar3',
                'title' => 'Make the timetable', 'cta' => 'Open timetable',
                'hint'  => 'Periods per class and teacher.',
                'done'  => Timetable::withoutGlobalScopes()->where('institute_id', $id)->exists(),
                'url'   => route('admin.timetable.index'),
            ];
        }

        if (Modules::availableTo($institute, 'fees')) {
            $steps[] = [
                'key' => 'fees', 'icon' => 'bi-cash-coin',
                'title' => 'Set up fees', 'cta' => 'Set fees',
                'hint'  => 'Fee heads per class - tuition, transport, exam...',
                'done'  => FeeStructure::withoutGlobalScopes()->where('institute_id', $id)->exists(),
                'url'   => route('admin.fees.index'),
            ];
        }

        return $steps;
    }
}
