<?php
namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use BelongsToInstitute, BelongsToAcademicSession;

    protected $fillable = [
        'institute_id','academic_session_id','edu_class_id','created_by','title','subject',
        'description','duration_minutes','total_marks','is_active','starts_at','ends_at',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'starts_at'  => 'datetime',
        'ends_at'    => 'datetime',
    ];

    public function institute(): BelongsTo  { return $this->belongsTo(Institute::class); }
    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function eduClass(): BelongsTo   { return $this->belongsTo(EduClass::class,'edu_class_id'); }
    public function creator(): BelongsTo    { return $this->belongsTo(User::class,'created_by')->withTrashed(); }
    public function questions(): HasMany    { return $this->hasMany(QuizQuestion::class)->orderBy('sort_order'); }
    public function attempts(): HasMany     { return $this->hasMany(QuizAttempt::class); }

    public function questionCount(): int    { return $this->questions()->count(); }
    public function attemptCount(): int     { return $this->attempts()->whereNotNull('completed_at')->count(); }
    public function isAvailable(): bool     {
        if (!$this->is_active) return false;
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) return false;
        if ($this->ends_at   && $now->gt($this->ends_at))   return false;
        return true;
    }
    public function recalcTotalMarks(): void {
        $this->update(['total_marks' => $this->questions()->sum('marks')]);
    }
}
