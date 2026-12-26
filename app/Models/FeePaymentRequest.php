<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A UPI payment a parent/student says they made, with the UTR number,
// waiting for the school to check its bank app and approve.
class FeePaymentRequest extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id', 'fee_collection_id', 'submitted_by', 'amount', 'utr', 'screenshot_path',
        'status', 'review_note', 'reviewed_by', 'reviewed_at', 'fee_payment_id',
    ];

    protected $casts = ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];

    public function collection(): BelongsTo { return $this->belongsTo(FeeCollection::class, 'fee_collection_id')->withoutGlobalScopes(); }
    public function submitter(): BelongsTo  { return $this->belongsTo(User::class, 'submitted_by')->withTrashed(); }
    public function reviewer(): BelongsTo   { return $this->belongsTo(User::class, 'reviewed_by')->withTrashed(); }
}
