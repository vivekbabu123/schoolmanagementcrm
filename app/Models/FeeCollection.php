<?php
namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeCollection extends Model
{
    use BelongsToAcademicSession;

    protected $fillable = [
        'academic_session_id','fee_structure_id','student_id','amount','paid_amount',
        'due_date','paid_date','status','receipt_number','remarks','collected_by',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date'    => 'date',
        'paid_date'   => 'date',
    ];

    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function feeStructure(): BelongsTo { return $this->belongsTo(FeeStructure::class); }
    public function student(): BelongsTo      { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function collectedBy(): BelongsTo  { return $this->belongsTo(User::class, 'collected_by')->withTrashed(); }
    public function payments(): HasMany       { return $this->hasMany(FeePayment::class)->orderBy('id'); }

    public function balance(): float { return (float)$this->amount - (float)$this->paid_amount; }

    public function statusBadgeClass(): string {
        return match($this->status) {
            'paid'    => 'badge-fee-paid',
            'partial' => 'badge-fee-partial',
            'waived'  => 'badge-fee-waived',
            default   => 'badge-fee-pending',
        };
    }
}
