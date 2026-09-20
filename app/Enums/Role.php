<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'superadmin';
    case Admin      = 'admin';
    case Teacher    = 'teacher';
    case Student    = 'student';
    case Employee   = 'employee';
    case Guardian   = 'parent';

    public function label(): string
    {
        return match($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin      => 'Admin',
            self::Teacher    => 'Teacher',
            self::Student    => 'Student',
            self::Employee   => 'Employee',
            self::Guardian   => 'Parent',
        };
    }

    public function dashboardRoute(): string
    {
        return route(match($this) {
            self::SuperAdmin => 'superadmin.dashboard',
            self::Admin      => 'admin.dashboard',
            self::Teacher    => 'teacher.dashboard',
            self::Student    => 'student.dashboard',
            self::Employee   => 'employee.dashboard',
            self::Guardian   => 'guardian.dashboard',
        });
    }

    public function avatarColor(): string
    {
        return match($this) {
            self::SuperAdmin => 'primary',
            self::Admin      => 'danger',
            self::Teacher    => 'success',
            self::Student    => 'info',
            self::Employee   => 'warning',
            self::Guardian   => 'secondary',
        };
    }

    /** Roles that belong inside an institute */
    public static function instituteRoles(): array
    {
        return [self::Admin, self::Teacher, self::Student, self::Employee, self::Guardian];
    }
}
