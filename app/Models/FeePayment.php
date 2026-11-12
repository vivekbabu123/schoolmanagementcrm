<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    protected $casts = [
        'amount'  => 'decimal:2',
        'paid_on' => 'date',
    ];

    public function collection(): BelongsTo  { return $this->belongsTo(FeeCollection::class, 'fee_collection_id'); }
    public function collectedBy(): BelongsTo { return $this->belongsTo(User::class, 'collected_by')->withTrashed(); }

    public function modeLabel(): string
    {
        return self::MODES[$this->payment_mode] ?? ucfirst($this->payment_mode);
    }

    public static function generateReceiptNumber(): string
    {
        return 'RCP-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
    }
}
