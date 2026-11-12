<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

// One installment against a FeeCollection (bill). Not session-scoped itself -
// it is always reached through its collection, which is.
class FeePayment extends Model
{
    public const MODES = [
        'cash'   => 'Cash',
        'upi'    => 'UPI',
        'cheque' => 'Cheque',
        'bank'   => 'Bank Transfer',
        'card'   => 'Card',
    ];

    protected $fillable = [
        'institute_id', 'fee_collection_id', 'amount', 'paid_on', 'payment_mode',
        'receipt_number', 'remarks', 'collected_by',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'paid_on'      => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function institute(): BelongsTo   { return $this->belongsTo(Institute::class); }
    public function collection(): BelongsTo  { return $this->belongsTo(FeeCollection::class, 'fee_collection_id'); }
    public function collectedBy(): BelongsTo { return $this->belongsTo(User::class, 'collected_by')->withTrashed(); }
    public function cancelledBy(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by')->withTrashed(); }

    // Payments that count towards the bill (i.e. not cancelled).
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->payment_mode] ?? ucfirst($this->payment_mode);
    }

    // Next sequential receipt, e.g. "RPS/2026-27/0001". MUST be called inside
    // the same DB transaction that creates the payment: the counter row is
    // locked until commit, so concurrent collections can never get the same
    // number, and a rolled-back payment releases its number again.
    public static function nextReceiptNumber(Institute $institute, string $sessionLabel): string
    {
        $label = trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $sessionLabel), '-') ?: 'NA';

        DB::table('receipt_sequences')->insertOrIgnore([
            'institute_id'  => $institute->id,
            'session_label' => $label,
            'last_number'   => 0,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $seq = DB::table('receipt_sequences')
            ->where('institute_id', $institute->id)
            ->where('session_label', $label)
            ->lockForUpdate()
            ->first();

        $next = $seq->last_number + 1;

        DB::table('receipt_sequences')->where('id', $seq->id)->update(['last_number' => $next, 'updated_at' => now()]);

        return sprintf('%s/%s/%04d', $institute->receiptPrefix(), $label, $next);
    }
}
