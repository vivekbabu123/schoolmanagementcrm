<?php
namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    use BelongsToInstitute, BelongsToAcademicSession;

    protected $fillable = [
        'institute_id','academic_session_id','edu_class_id','section_id','teacher_id',
        'day_of_week','period_number','subject','start_time','end_time','room',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time'   => 'datetime:H:i',
    ];

    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function eduClass(): BelongsTo  { return $this->belongsTo(EduClass::class); }
    public function section(): BelongsTo   { return $this->belongsTo(Section::class); }
    public function teacher(): BelongsTo   { return $this->belongsTo(User::class, 'teacher_id')->withTrashed(); }
    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }

    public static function days(): array
    {
        return ['monday','tuesday','wednesday','thursday','friday','saturday'];
    }

    public static function dayLabel(string $day): string
    {
        return ucfirst($day);
    }

    public function timeRange(): string
    {
        if ($this->start_time && $this->end_time) {
            return $this->start_time->format('h:i A').' – '.$this->end_time->format('h:i A');
        }
        return '';
    }
}
