<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = ['edu_class_id', 'name', 'capacity', 'class_teacher_id'];

    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id')->withTrashed();
    }

    // ── Relationships ──────────────────────────────────────────

    public function eduClass(): BelongsTo
    {
        return $this->belongsTo(EduClass::class, 'edu_class_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'section_id')
                    ->where('role', Role::Student->value);
    }

    public function studentCount(): int
    {
        return $this->students()->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->studentCount() >= $this->capacity;
    }
}
