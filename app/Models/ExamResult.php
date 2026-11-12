<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResult extends Model
{
    protected $fillable = ['exam_id','student_id','marks_obtained','grade','result','remarks'];

    public function exam(): BelongsTo    { return $this->belongsTo(Exam::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class,'student_id')->withTrashed(); }

    public function percentage(): float {
        if (!$this->exam || !$this->exam->max_marks) return 0;
        return round($this->marks_obtained / $this->exam->max_marks * 100, 1);
    }
    public static function calcGrade(float $pct): string {
        return match(true) {
            $pct >= 90 => 'A+', $pct >= 80 => 'A',
            $pct >= 70 => 'B+', $pct >= 60 => 'B',
            $pct >= 50 => 'C',  $pct >= 35 => 'D',
            default    => 'F',
        };
    }
}