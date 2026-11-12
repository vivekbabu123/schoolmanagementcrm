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
        'academic_session_id','fee_structure_id','student_id','amount','concession_amount','paid_amount',
        'due_date','paid_date','status','receipt_number','remarks','collected_by',
    ];

    // amount = net payable after concession; concession_amount = discount
    // given; their sum is the structure's original fee.
    protected $casts = [
        'amount'            => 'decimal:2',
        'concession_amount' => 'decimal:2',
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

    // Original fee before any concession.
    public function grossAmount(): float { return (float)$this->amount + (float)$this->concession_amount; }

    // Re-derives the cached paid_amount/status from non-cancelled payments.
    // paid_date/receipt_number/collected_by/remarks mirror the latest active
    // installment so the existing student/guardian views keep working.
    // Call inside the transaction that changed the payments.
    public function recalculatePaid(): void
    {
        $active = $this->payments()->active()->get();
        $latest = $active->last();
        $paid   = (float) $active->sum('amount');

        $status = match (true) {
            $this->status === 'waived'      => 'waived',
            // Fully covered by a concession (e.g. RTE) and nothing paid.
            (float) $this->amount <= 0 && $paid <= 0 => 'waived',
            $paid >= (float) $this->amount  => 'paid',
            $paid > 0                       => 'partial',
            default                         => 'pending',
        };

        $this->update([
            'paid_amount'    => $paid,
            'status'         => $status,
            'paid_date'      => $latest?->paid_on,
            'receipt_number' => $latest?->receipt_number,
            'remarks'        => $latest?->remarks,
            'collected_by'   => $latest?->collected_by,
        ]);
    }

    public function statusBadgeClass(): string {
        return match($this->status) {
            'paid'    => 'badge-fee-paid',
            'partial' => 'badge-fee-partial',
            'waived'  => 'badge-fee-waived',
            default   => 'badge-fee-pending',
        };
    }
}
