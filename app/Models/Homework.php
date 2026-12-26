<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One homework entry in the class diary. section_id null = whole class.
class Homework extends Model
{
    use BelongsToAcademicSession, BelongsToInstitute;

    protected $table = 'homeworks';

    protected $fillable = [
        'institute_id', 'academic_session_id', 'edu_class_id', 'section_id', 'created_by',
        'subject', 'title', 'description', 'assigned_on', 'due_date',
        'attachment_path', 'attachment_name',
    ];

    protected $casts = [
        'assigned_on' => 'date',
        'due_date'    => 'date',
    ];

    public function eduClass(): BelongsTo { return $this->belongsTo(EduClass::class, 'edu_class_id'); }
    public function section(): BelongsTo  { return $this->belongsTo(Section::class); }
    public function teacher(): BelongsTo  { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    // Homework a student should see: their class, and either the whole
    // class or their own section.
    public function scopeForStudent(Builder $query, User $student): Builder
    {
        if (! $student->edu_class_id) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('edu_class_id', $student->edu_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $student->section_id));
    }

    public function appliesTo(User $student): bool
    {
        return (int) $student->edu_class_id === (int) $this->edu_class_id
            && ($this->section_id === null || (int) $this->section_id === (int) $student->section_id);
    }

    // Staff of the school, the students it is for, and their parents.
    public function visibleTo(User $user): bool
    {
        if ((int) $user->institute_id !== (int) $this->institute_id) {
            return false;
        }

        return match (true) {
            $user->isAdmin(), $user->isTeacher() => true,
            $user->isStudent()                   => $this->appliesTo($user),
            $user->isGuardian()                  => $user->children()->get()->contains(fn ($child) => $this->appliesTo($child)),
            default                              => false,
        };
    }

    public function editableBy(User $user): bool
    {
        return (int) $user->institute_id === (int) $this->institute_id
            && ($user->isAdmin() || (int) $this->created_by === (int) $user->id);
    }

    public function classLabel(): string
    {
        return ($this->eduClass?->name ?? 'Class').($this->section ? ' - '.$this->section->name : '');
    }

    // A steady colour per subject, so Maths always looks like Maths.
    public function subjectTone(): string
    {
        return match ($this->subject) {
            'Mathematics'    => 'indigo',
            'English'        => 'violet',
            'Hindi', 'Sanskrit' => 'amber',
            'Science', 'Physics', 'Chemistry', 'Biology' => 'green',
            'Social Science', 'History', 'Geography', 'Political Science' => 'blue',
            'Computer'       => 'teal',
            default          => ['rose', 'teal', 'blue', 'violet'][crc32((string) $this->subject) % 4],
        };
    }

    public function attachmentIsImage(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|webp)$/i', (string) $this->attachment_path);
    }

    // "Due today" / "Due tomorrow" / "Due Mon, 29 Dec"
    public function dueLabel(): ?string
    {
        if (! $this->due_date) {
            return null;
        }

        return match (true) {
            $this->due_date->isToday()    => 'Due today',
            $this->due_date->isTomorrow() => 'Due tomorrow',
            $this->due_date->isPast()     => 'Was due '.$this->due_date->format('D, d M'),
            default                       => 'Due '.$this->due_date->format('D, d M'),
        };
    }
}
