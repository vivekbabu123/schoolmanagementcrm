<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Institute;
use App\Models\User;
use Closure;

// The "Login ID" (users.username): a short, unique handle so students and
// parents without an email can still sign in. Auto-generated from the
// institute's initials ("Raj Public School" -> "RPS-1001"), editable by the
// admin, stored upper-case so login is case-insensitive on every database.
class LoginId
{
    public const PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{2,29}$/';

    public static function normalize(?string $input): ?string
    {
        $value = strtoupper(trim((string) $input));

        return $value === '' ? null : $value;
    }

    public static function generate(?Institute $institute): string
    {
        $prefix = $institute ? $institute->receiptPrefix() : 'SA';

        // Highest numeric suffix already used with this prefix (deleted users
        // included, so an ID is never handed to a second person).
        $max = User::withTrashed()
            ->where('username', 'like', $prefix.'-%')
            ->pluck('username')
            ->map(fn ($u) => substr($u, strlen($prefix) + 1))
            ->filter(fn ($n) => ctype_digit($n))
            ->map(fn ($n) => (int) $n)
            ->max();

        $next = max(1000, (int) $max) + 1;

        // Two institutes can share initials, and an admin may have typed an
        // ID by hand - step past anything already taken.
        while (User::withTrashed()->where('username', "{$prefix}-{$next}")->exists()) {
            $next++;
        }

        return "{$prefix}-{$next}";
    }

    // Validation for a Login ID typed by an admin. No "@" (that means email
    // on the login form) and not a bare mobile number (that means phone).
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $value = (string) $value;

            if (! preg_match(self::PATTERN, $value)) {
                $fail('Login ID must be 3-30 characters: letters, numbers, dot, dash or underscore.');
            } elseif (Phone::normalize($value) !== null) {
                $fail('Login ID cannot be a mobile number - students can already log in with their mobile.');
            }
        };
    }
}
