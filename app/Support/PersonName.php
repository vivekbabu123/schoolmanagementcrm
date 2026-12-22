<?php

declare(strict_types=1);

namespace App\Support;

// "surinder kumar" -> "Surinder Kumar". Names someone already capitalised
// on purpose ("McDonald", "D'Souza") are left alone.
class PersonName
{
    public static function tidy(?string $name): ?string
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $name));

        if ($name === '') {
            return null;
        }

        return mb_strtolower($name) === $name || mb_strtoupper($name) === $name
            ? mb_convert_case(mb_strtolower($name), MB_CASE_TITLE)
            : $name;
    }
}
