<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    protected $fillable = [
        'quiz_id','student_id','answers','score','total_marks',
        'correct_count','wrong_count','started_at','completed_at',
    ];

    protected $casts = [
        'answers'      => 'array',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function quiz(): BelongsTo    { return $this->belongsTo(Quiz::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class,'student_id')->withTrashed(); }

    public function isCompleted(): bool  { return $this->completed_at !== null; }
    public function percentage(): float  {
        if (!$this->total_marks) return 0;
        return round($this->score / $this->total_marks * 100, 1);
    }
    public function grade(): string      { return ExamResult::calcGrade($this->percentage()); }
    public function timeTaken(): ?string {
        if (!$this->started_at || !$this->completed_at) return null;
        $diff = $this->started_at->diffInSeconds($this->completed_at);
        return gmdate('i:s', $diff) . ' min';
    }
}
