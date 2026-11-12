<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Attendance;
use App\Models\SelfAttendance;
use App\Models\User;
use Carbon\Carbon;

// What a student/parent sees about attendance. The source of truth is the
// class attendance marked by the class teacher or admin (the same data the
// report card and admin reports use). Institutes that only use selfie
// check-ins have no class attendance, so we fall back to those.
class StudentAttendance
{
    public const STATUS_LABELS = [
        'present' => 'Present',
        'late'    => 'Late',
        'absent'  => 'Absent',
        'excused' => 'Excused',
    ];

    public const STATUS_BADGES = [
        'present' => 'bg-success-subtle text-success border border-success-subtle',
        'late'    => 'bg-warning-subtle text-warning border border-warning-subtle',
        'absent'  => 'bg-danger-subtle text-danger border border-danger-subtle',
        'excused' => 'bg-info-subtle text-info border border-info-subtle',
    ];

    // Month summary. pct is attended (present + late) out of days actually
    // marked - not out of calendar days, which counted Sundays/holidays.
    public static function month(User $student, ?Carbon $month = null): array
    {
        $month = ($month ?? today())->copy();

        $rows = Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereYear('date', $month->year)->whereMonth('date', $month->month)
            ->pluck('status');

        if ($rows->isNotEmpty()) {
            $attended = $rows->filter(fn ($s) => in_array($s, ['present', 'late'], true))->count();

            return [
                'source'   => 'class',
                'present'  => $rows->filter(fn ($s) => $s === 'present')->count(),
                'late'     => $rows->filter(fn ($s) => $s === 'late')->count(),
                'absent'   => $rows->filter(fn ($s) => $s === 'absent')->count(),
                'excused'  => $rows->filter(fn ($s) => $s === 'excused')->count(),
                'attended' => $attended,
                'marked'   => $rows->count(),
                'pct'      => (int) round($attended / $rows->count() * 100),
            ];
        }

        $selfies = SelfAttendance::where('user_id', $student->id)
            ->whereYear('date', $month->year)->whereMonth('date', $month->month)->count();

        // Selfie check-ins only record presence, so there is no honest %.
        return ['source' => $selfies ? 'selfie' : 'none', 'present' => $selfies, 'late' => 0, 'absent' => 0,
                'excused' => 0, 'attended' => $selfies, 'marked' => 0, 'pct' => null];
    }

    // Today's class-attendance status ('present', 'absent', ...) or null if not marked yet.
    public static function today(User $student): ?string
    {
        return Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereDate('date', today())
            ->value('status');
    }
}
