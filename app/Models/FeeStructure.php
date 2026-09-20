<?php
namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends Model
{
    use BelongsToInstitute, BelongsToAcademicSession;

    protected $fillable = ['institute_id','academic_session_id','edu_class_id','name','amount','frequency','due_day','description','is_active'];

    protected $casts = ['is_active' => 'boolean', 'amount' => 'decimal:2'];

    public function institute(): BelongsTo  { return $this->belongsTo(Institute::class); }
    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function eduClass(): BelongsTo   { return $this->belongsTo(EduClass::class, 'edu_class_id'); }
    public function collections(): HasMany  { return $this->hasMany(FeeCollection::class); }

    public function frequencyLabel(): string {
        return match($this->frequency) {
            'one_time'   => 'One Time',
            'monthly'    => 'Monthly',
            'quarterly'  => 'Quarterly',
            'annually'   => 'Annual',
            default      => ucfirst($this->frequency),
        };
    }

    public function totalCollected(): float {
        return (float) $this->collections()->sum('paid_amount');
    }

    public function pendingCount(): int {
        return $this->collections()->whereIn('status', ['pending','partial'])->count();
    }
}
