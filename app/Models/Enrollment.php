<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id', 'academic_session_id', 'student_id',
        'edu_class_id', 'section_id', 'status',
    ];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function eduClass(): BelongsTo
    {
        return $this->belongsTo(EduClass::class, 'edu_class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
