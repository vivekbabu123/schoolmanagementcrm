<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = ['edu_class_id','section_id','student_id','date','status','marked_by'];

    protected $casts = ['date' => 'date'];

    public function eduClass(): BelongsTo  { return $this->belongsTo(EduClass::class, 'edu_class_id'); }
    public function section(): BelongsTo   { return $this->belongsTo(Section::class); }
    public function student(): BelongsTo   { return $this->belongsTo(User::class, 'student_id'); }
    public function markedBy(): BelongsTo  { return $this->belongsTo(User::class, 'marked_by'); }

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
