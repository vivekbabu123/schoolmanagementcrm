<?php

declare(strict_types=1);

namespace App\Support;

// Indian-system rupee amounts in words for receipts:
// 125050.50 -> "One Lakh Twenty Five Thousand Fifty Rupees and Fifty Paise Only".
class AmountInWords
{
    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function rupees(float $amount): string
    {
        $paiseTotal = (int) round($amount * 100);
        $rupees     = intdiv($paiseTotal, 100);
        $paise      = $paiseTotal % 100;

        $words = $rupees === 0 ? 'Zero' : self::number($rupees);
        $text  = $words . ' Rupee' . ($rupees === 1 ? '' : 's');

        if ($paise > 0) {
            $text .= ' and ' . self::belowHundred($paise) . ' Paise';
        }

        return $text . ' Only';
    }

    private static function number(int $n): string
    {
        $parts = [];

        foreach ([10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $unit => $name) {
            if ($n >= $unit) {
                $count = intdiv($n, $unit);
                // Above 99 crore the crore count itself needs full wording.
                $parts[] = ($unit === 10000000 ? self::number($count) : self::belowHundred($count)) . ' ' . $name;
                $n %= $unit;
            }
        }

        if ($n > 0) {
            $parts[] = self::belowHundred($n);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $n): string
    {
        if ($n < 20) {
            return self::ONES[$n];
        }

        return trim(self::TENS[intdiv($n, 10)] . ' ' . self::ONES[$n % 10]);
    }
}
