<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\EduClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Collection;

// Which class/section groups a teacher is in charge of, for marking daily
// student attendance. A teacher assigned to a whole class may mark any of
// its sections (or the class as a whole); a section's class teacher may
// mark only that section.
class ClassTeacher
{
    // [['class' => EduClass, 'section' => ?Section], ...]
    public static function groupsFor(User $teacher): Collection
    {
        $groups = collect();

        $classes = EduClass::withoutGlobalScopes()->where('institute_id', $teacher->institute_id)
            ->where('class_teacher_id', $teacher->id)->with('sections')->orderBy('order')->orderBy('name')->get();

        foreach ($classes as $class) {
            if ($class->sections->isEmpty()) {
                $groups->push(['class' => $class, 'section' => null]);
            }
            foreach ($class->sections as $section) {
                $groups->push(['class' => $class, 'section' => $section]);
            }
        }

        $sections = Section::with('eduClass')->where('class_teacher_id', $teacher->id)
            ->whereHas('eduClass', fn ($q) => $q->withoutGlobalScopes()->where('institute_id', $teacher->institute_id))
            ->get();

        foreach ($sections as $section) {
            $groups->push(['class' => $section->eduClass, 'section' => $section]);
        }

        return $groups->unique(fn ($g) => $g['class']->id . '-' . ($g['section']?->id ?? 0))->values();
    }

    public static function canMark(User $teacher, int $classId, ?int $sectionId): bool
    {
        $class = EduClass::withoutGlobalScopes()->where('institute_id', $teacher->institute_id)->find($classId);

        if (! $class) {
            return false;
        }

        if ((int) $class->class_teacher_id === $teacher->id) {
            return true;   // whole-class teacher: any section, or all
        }

        if (! $sectionId) {
            return false;
        }

        return Section::where('id', $sectionId)->where('edu_class_id', $classId)
            ->where('class_teacher_id', $teacher->id)->exists();
    }
}
