<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAcademicSession;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToAcademicSession, BelongsToInstitute;

    public const CATEGORIES = [
        'Electricity & water' => 'bi-lightning-charge',
        'Rent'                => 'bi-house',
        'Stationery & printing' => 'bi-printer',
        'Repairs & maintenance' => 'bi-tools',
        'Transport & fuel'    => 'bi-bus-front',
        'Events & functions'  => 'bi-balloon',
        'Internet & phone'    => 'bi-wifi',
        'Cleaning & supplies' => 'bi-bucket',
        'Furniture & equipment' => 'bi-easel',
        'Marketing'           => 'bi-megaphone',
        'Other'               => 'bi-three-dots',
    ];

    public const MODES = ['cash' => 'Cash', 'upi' => 'UPI', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'];

    protected $fillable = [
        'institute_id', 'academic_session_id', 'spent_on', 'category', 'description', 'paid_to',
        'amount', 'payment_mode', 'bill_path', 'created_by',
    ];

    protected $casts = ['spent_on' => 'date', 'amount' => 'decimal:2'];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    public function icon(): string { return self::CATEGORIES[$this->category] ?? 'bi-receipt'; }
}
