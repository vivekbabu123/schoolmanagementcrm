<?php

declare(strict_types=1);

namespace App\Support;

use Closure;

// Indian mobile numbers, stored as a bare 10-digit string ("9876543210").
// Accepts what people actually type: "+91 98765 43210", "098765-43210",
// "91 9876543210", "(987) 654-3210".
class Phone
{
    // 10-digit mobile, or null if the input is empty or not a valid mobile.
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }

    // "98765 43210" for display.
    public static function format(?string $phone): string
    {
        return $phone && strlen($phone) === 10 ? substr($phone, 0, 5) . ' ' . substr($phone, 5) : (string) $phone;
    }

    // Validation rule for an optional phone field: empty is fine, anything
    // else must normalise to a valid mobile.
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (filled($value) && self::normalize((string) $value) === null) {
                $fail('Enter a valid 10-digit Indian mobile number.');
            }
        };
    }
}
