<?php

declare(strict_types=1);

namespace App\Enums;

enum Status: string
{
    case Active   = 'active';
    case Inactive = 'inactive';
    case Pending  = 'pending';

    public function label(): string
    {
        return match($this) {
            self::Active   => 'Active',
            self::Inactive => 'Inactive',
            self::Pending  => 'Pending Approval',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::Active   => 'bg-success bg-opacity-10 text-success',
            self::Inactive => 'bg-secondary bg-opacity-10 text-secondary',
            self::Pending  => 'bg-warning bg-opacity-10 text-warning',
        };
    }
}
