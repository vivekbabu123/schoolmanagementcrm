<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Feature modules that a plan can include or leave out, and that the
// SuperAdmin can switch off platform-wide. Dashboard, users, classes,
// academic sessions, promotion and profile are core and always on.
//
// A module is available to an institute when it is switched on globally
// AND the institute's plan includes it (a plan with modules = null
// includes everything).
class Modules
{
    // key => [label, icon, description, route-name patterns it owns]
    public const ALL = [
        'attendance' => ['Attendance', 'bi-calendar-check', 'Daily class attendance by teachers and admin',
            ['admin.attendance.*', 'teacher.class-attendance.*', 'guardian.child.attendance']],
        'selfie_attendance' => ['Selfie Attendance', 'bi-camera', 'Staff and students mark attendance with a photo',
            ['admin.self_attendance.*', 'teacher.attendance.*', 'student.attendance.*', 'employee.attendance.*']],
        'fees' => ['Fees', 'bi-cash-coin', 'Fee structures, collection, receipts, concessions and fines',
            ['admin.fees.*', 'student.fees.*', 'guardian.child.fees*', 'fee-receipts.*']],
        'salaries' => ['Salaries', 'bi-wallet2', 'Staff salary generation and payment',
            ['admin.salaries.*', 'employee.salaries.*']],
        'exams' => ['Exams & Results', 'bi-clipboard2-check', 'Exams, marks and printable report cards',
            ['admin.exams.*', 'student.exams.*', 'guardian.child.results', 'report-cards.*']],
        'timetable' => ['Timetable', 'bi-calendar3', 'Class and teacher timetables',
            ['admin.timetable.*', 'teacher.timetable.*', 'student.timetable.*']],
        'notices' => ['Notice Board', 'bi-megaphone', 'Notices for staff, students and parents',
            ['admin.notices.*', 'teacher.notices.*', 'student.notices.*', 'guardian.notices']],
        'leaves' => ['Leaves', 'bi-calendar-minus', 'Leave requests and approvals',
            ['admin.leaves.*', 'teacher.leaves.*', 'student.leaves.*', 'employee.leaves.*']],
        'documents' => ['Documents', 'bi-file-earmark-check', 'Document upload and verification',
            ['admin.documents.*', 'teacher.documents.*', 'student.documents.*', 'employee.documents.*']],
        'learning' => ['Videos & Study Material', 'bi-camera-video', 'Video lectures and study material for students',
            ['teacher.videos.*', 'teacher.materials.*', 'student.videos.*', 'student.materials.*']],
        'homework' => ['Homework', 'bi-journal-check', 'Daily homework diary from teachers, seen by students and parents',
            ['admin.homework.*', 'teacher.homework.*', 'student.homework.*', 'guardian.homework.*', 'homework.*']],
        'quizzes' => ['Quizzes', 'bi-patch-question', 'Online quizzes for students',
            ['teacher.quizzes.*', 'student.quizzes.*']],
        'parent_tasks' => ['Parent Tasks', 'bi-clipboard2-plus', 'Tasks from teachers to parents',
            ['teacher.tasks.*', 'guardian.tasks.*']],
        'id_cards' => ['ID Cards & Certificates', 'bi-person-vcard', 'Printable ID cards and bonafide, character and transfer certificates',
            ['admin.id-cards.*', 'admin.certificates.*']],
        'enquiries' => ['Admission Enquiries', 'bi-person-lines-fill', 'Admission leads with follow-ups and an online enquiry form',
            ['admin.enquiries.*', 'enquiry-form.*']],
        'expenses' => ['Expense Book', 'bi-wallet', 'Daily school expenses and a monthly income vs expense summary',
            ['admin.expenses.*']],
        'reports' => ['Reports', 'bi-bar-chart-line', 'Fee defaulters, collection and attendance reports with export',
            ['admin.reports.*']],
    ];

    private static ?array $disabledCache = null;

    public static function keys(): array
    {
        return array_keys(self::ALL);
    }

    public static function label(string $key): string
    {
        return self::ALL[$key][0] ?? Str::headline($key);
    }

    // Module that owns a route, or null for core routes.
    public static function forRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        foreach (self::ALL as $key => [, , , $patterns]) {
            if (Str::is($patterns, $routeName)) {
                return $key;
            }
        }

        return null;
    }

    // ── Platform-wide switches (SuperAdmin "Modules" panel) ──────

    public static function disabledGlobally(): array
    {
        return self::$disabledCache ??= json_decode(
            (string) DB::table('platform_settings')->where('key', 'disabled_modules')->value('value'), true
        ) ?: [];
    }

    public static function enabledGlobally(string $key): bool
    {
        return ! in_array($key, self::disabledGlobally(), true);
    }

    public static function setDisabledGlobally(array $keys): void
    {
        $keys = array_values(array_intersect(self::keys(), $keys));

        DB::table('platform_settings')->updateOrInsert(
            ['key' => 'disabled_modules'],
            ['value' => json_encode($keys), 'updated_at' => now()]
        );

        self::$disabledCache = $keys;
    }

    // ── Per institute / user ──────────────────────────────────

    public static function availableTo(?Institute $institute, string $key): bool
    {
        if (! self::enabledGlobally($key)) {
            return false;
        }

        $planModules = $institute?->plan?->modules;

        return $planModules === null || in_array($key, $planModules, true);
    }

    public static function allowedFor(?User $user, string $key): bool
    {
        if (! $user || $user->isSuperAdmin()) {
            return true;
        }

        return self::availableTo($user->institute, $key);
    }

    public static function flushCache(): void
    {
        self::$disabledCache = null;
    }
}
