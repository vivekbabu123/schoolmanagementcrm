<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EduClass extends Model
{
    use BelongsToInstitute;

    protected $table = 'edu_classes';

    protected $fillable = ['institute_id', 'name', 'description', 'order', 'class_teacher_id'];

    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'class_teacher_id')->withTrashed();
    }

    // ── Relationships ──────────────────────────────────────────

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class, 'edu_class_id')->orderBy('name');
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'edu_class_id')
                    ->where('role', Role::Student->value);
    }

    // ── Helpers ────────────────────────────────────────────────

    public function studentCount(): int
    {
        return $this->students()->count();
    }
}
