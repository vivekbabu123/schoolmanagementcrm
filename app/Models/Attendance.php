<?php
namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use BelongsToAcademicSession;

    protected $fillable = ['academic_session_id','edu_class_id','section_id','student_id','date','status','marked_by'];

    protected $casts = ['date' => 'date'];

    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function eduClass(): BelongsTo  { return $this->belongsTo(EduClass::class, 'edu_class_id'); }
    public function section(): BelongsTo   { return $this->belongsTo(Section::class); }
    public function student(): BelongsTo   { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function markedBy(): BelongsTo  { return $this->belongsTo(User::class, 'marked_by')->withTrashed(); }

    public function statusClass(): string {
        return match($this->status) {
            'present' => 'att-present',
            'absent'  => 'att-absent',
            'late'    => 'att-late',
            'excused' => 'att-excused',
            default   => '',
        };
    }
}
