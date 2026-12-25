<?php

declare(strict_types=1);

namespace App\Support;

// The usual classes for each kind of institute, for one-click setup.
class ClassTemplates
{
    /** @return list<string> */
    public static function for(?string $type): array
    {
        return match ($type) {
            'college' => [
                'BA 1st Year', 'BA 2nd Year', 'BA 3rd Year',
                'B.Com 1st Year', 'B.Com 2nd Year', 'B.Com 3rd Year',
                'B.Sc 1st Year', 'B.Sc 2nd Year', 'B.Sc 3rd Year',
            ],
            'coaching'   => ['Class 9', 'Class 10', 'Class 11', 'Class 12', 'NEET', 'JEE'],
            'university' => ['Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'],
            default      => ['Nursery', 'LKG', 'UKG', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
        };
    }

    // "Class 5" for a bare number, the name as it is otherwise ("LKG", "BA 1st Year").
    public static function label(?string $name): string
    {
        return ctype_digit((string) $name) ? 'Class '.$name : (string) $name;
    }
}
