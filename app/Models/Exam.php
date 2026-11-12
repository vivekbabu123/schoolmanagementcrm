<?php
namespace App\Models;
use App\Models\Concerns\BelongsToAcademicSession;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BelongsToInstitute, BelongsToAcademicSession;

    protected $fillable = [
        'institute_id','academic_session_id','edu_class_id','name','subject','exam_date',
        'start_time','duration_minutes','max_marks','pass_marks',
        'status','instructions','created_by',
    ];
    protected $casts = ['exam_date'=>'date'];

    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function eduClass(): BelongsTo { return $this->belongsTo(EduClass::class,'edu_class_id'); }
    public function creator(): BelongsTo  { return $this->belongsTo(User::class,'created_by')->withTrashed(); }
    public function results(): HasMany    { return $this->hasMany(ExamResult::class); }

    public function statusBadgeClass(): string {
        return match($this->status) {
            'completed'  => 'badge-exam-completed',
            'ongoing'    => 'badge-exam-ongoing',
            'cancelled'  => 'badge-exam-cancelled',
            default      => 'badge-exam-scheduled',
        };
    }
    public function passPercentage(): float {
        $total = $this->results()->count();
        if (!$total) return 0;
        return round($this->results()->where('result','pass')->count() / $total * 100, 1);
    }
}