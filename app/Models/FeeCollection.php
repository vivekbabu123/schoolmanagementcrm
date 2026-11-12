<?php
namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeCollection extends Model
{
    use BelongsToAcademicSession;

    protected $fillable = [
        'academic_session_id','fee_structure_id','student_id','amount','concession_amount','fine_amount','fine_waived','paid_amount',
        'due_date','paid_date','status','receipt_number','remarks','collected_by',
    ];

    // amount = fee after concession; concession_amount = discount given
    // (amount + concession = the structure's original fee); fine_amount =
    // late fine accrued so far. The student owes amount + fine_amount.
    protected $casts = [
        'amount'            => 'decimal:2',
        'concession_amount' => 'decimal:2',
        'fine_amount'       => 'decimal:2',
        'fine_waived'       => 'boolean',
        'paid_amount' => 'decimal:2',
        'due_date'    => 'date',
        'paid_date'   => 'date',
    ];

    public function academicSession(): BelongsTo { return $this->belongsTo(AcademicSession::class); }
    public function feeStructure(): BelongsTo { return $this->belongsTo(FeeStructure::class); }
    public function student(): BelongsTo      { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function collectedBy(): BelongsTo  { return $this->belongsTo(User::class, 'collected_by')->withTrashed(); }
    public function payments(): HasMany       { return $this->hasMany(FeePayment::class)->orderBy('id'); }

    // Total owed: fee after concession plus any late fine.
    public function payable(): float { return (float)$this->amount + (float)$this->fine_amount; }

    public function balance(): float { return $this->payable() - (float)$this->paid_amount; }

    // Original fee before any concession.
    public function grossAmount(): float { return (float)$this->amount + (float)$this->concession_amount; }

    // Late fine due as of $asOf under the structure's rule; 0 once the bill
    // is settled/waived or the fine has been waived.
    public function accruedFine(?Carbon $asOf = null): float
    {
        if ($this->fine_waived || ! in_array($this->status, ['pending', 'partial'], true)) {
            return (float) $this->fine_amount;   // frozen
        }

        $structure = FeeStructure::withoutGlobalScopes()->find($this->fee_structure_id);
        $asOf      = ($asOf ?? today())->copy()->startOfDay();

        if (! $structure || $asOf->lte($this->due_date)) {
            return 0.0;
        }

        return $structure->lateFineFor((int) $this->due_date->diffInDays($asOf));
    }

    // Brings fine_amount (and so status) up to date for an open bill.
    // Returns true if anything changed.
    public function refreshFine(?Carbon $asOf = null): bool
    {
        if ($this->fine_waived || ! in_array($this->status, ['pending', 'partial'], true)) {
            return false;
        }

        $fine = $this->accruedFine($asOf);

        if (abs($fine - (float) $this->fine_amount) < 0.005) {
            return false;
        }

        $this->update(['fine_amount' => $fine]);
        $this->recalculatePaid();

        return true;
    }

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
            (float) $this->amount <= 0 && (float) $this->fine_amount <= 0 && $paid <= 0 => 'waived',
            // Fee paid but late fine outstanding is still partial.
            $paid >= $this->payable()       => 'paid',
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
