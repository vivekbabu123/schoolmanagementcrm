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

    protected $fillable = ['institute_id','academic_session_id','edu_class_id','name','amount','frequency','due_day','description','is_active',
                           'late_fine_type','late_fine_amount','late_fine_grace_days','late_fine_max'];

    protected $casts = ['is_active' => 'boolean', 'amount' => 'decimal:2', 'late_fine_amount' => 'decimal:2', 'late_fine_max' => 'decimal:2'];

    // Validation rules for the late-fine settings (create form + settings form).
    public static function lateFineRules(): array
    {
        return [
            'late_fine_type'       => ['nullable', 'in:none,per_day,fixed'],
            'late_fine_amount'     => ['nullable', 'required_if:late_fine_type,per_day,fixed', 'numeric', 'min:0', 'max:999999'],
            'late_fine_grace_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'late_fine_max'        => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    // Normalises validated late-fine input into column values.
    public static function lateFineAttributes(array $data): array
    {
        $type = $data['late_fine_type'] ?? 'none';

        return [
            'late_fine_type'       => $type,
            'late_fine_amount'     => $type === 'none' ? 0 : (float) ($data['late_fine_amount'] ?? 0),
            'late_fine_grace_days' => (int) ($data['late_fine_grace_days'] ?? 0),
            'late_fine_max'        => $type === 'none' || ! isset($data['late_fine_max']) || $data['late_fine_max'] === '' ? null : (float) $data['late_fine_max'],
        ];
    }

    public function hasLateFine(): bool
    {
        return $this->late_fine_type !== 'none' && (float) $this->late_fine_amount > 0;
    }

    // Fine for a bill that is $daysOverdue days past its due date.
    public function lateFineFor(int $daysOverdue): float
    {
        $late = $daysOverdue - (int) $this->late_fine_grace_days;

        if (! $this->hasLateFine() || $late <= 0) {
            return 0.0;
        }

        $fine = $this->late_fine_type === 'per_day'
            ? $late * (float) $this->late_fine_amount
            : (float) $this->late_fine_amount;

        return round($this->late_fine_max !== null ? min($fine, (float) $this->late_fine_max) : $fine, 2);
    }

    public function lateFineLabel(): string
    {
        if (! $this->hasLateFine()) {
            return 'No late fine';
        }

        $text = '₹' . number_format((float) $this->late_fine_amount, 0) . ($this->late_fine_type === 'per_day' ? '/day' : ' once');
        if ($this->late_fine_grace_days) $text .= " after {$this->late_fine_grace_days} day(s) grace";
        if ($this->late_fine_max !== null) $text .= ', max ₹' . number_format((float) $this->late_fine_max, 0);

        return $text;
    }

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
