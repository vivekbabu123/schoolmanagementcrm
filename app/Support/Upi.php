<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Institute;

// upi://pay links for the school's UPI ID. Shown as a QR that any UPI app
// (GPay, PhonePe, Paytm, BHIM) can scan; the amount is filled in for them.
class Upi
{
    public const ID_PATTERN = '/^[A-Za-z0-9._-]{2,256}@[A-Za-z][A-Za-z0-9.-]{1,64}$/';

    public static function link(Institute $school, float $amount, string $note): ?string
    {
        if (! $school->upi_id) {
            return null;
        }

        return 'upi://pay?'.http_build_query([
            'pa' => $school->upi_id,
            'pn' => mb_substr($school->bank_account_name ?: $school->name, 0, 50),
            'am' => number_format($amount, 2, '.', ''),
            'cu' => 'INR',
            'tn' => mb_substr($note, 0, 60),
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
