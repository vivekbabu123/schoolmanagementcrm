<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\User;
use Illuminate\Support\Collection;

// Each Exam row is one subject paper ("Half Yearly" / Maths). A report card
// groups every paper of the same class + academic session + exam name.
// Names are compared case/space-insensitively so "Half Yearly" and
// "half  yearly " land on the same card.
//
// All queries run unscoped: a report card must open for any session, not
// just the one the viewer is currently switched to.
class ReportCard
{
    public static function normalize(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $name)));
    }

    // Report cards a student has at least one result for, newest first:
    // [['session_id', 'session_label', 'exam', 'date'], ...]
    public static function availableFor(User $student): Collection
    {
        $exams = Exam::withoutGlobalScopes()
            ->whereIn('id', ExamResult::where('student_id', $student->id)->select('exam_id'))
            ->get(['id', 'name', 'academic_session_id', 'exam_date']);

        $labels = AcademicSession::whereIn('id', $exams->pluck('academic_session_id')->filter()->unique())->pluck('label', 'id');

        return $exams
            ->groupBy(fn ($e) => $e->academic_session_id . '|' . self::normalize($e->name))
            ->map(fn ($group) => [
                'session_id'    => $group->first()->academic_session_id,
                'session_label' => $labels[$group->first()->academic_session_id] ?? null,
                'exam'          => trim($group->first()->name),
                'date'          => $group->max('exam_date'),
            ])
            ->sortByDesc('date')
            ->values();
    }

    public static function build(User $student, ?int $sessionId, string $examName): ?array
    {
        $key = self::normalize($examName);

        // The class the student sat this exam in - may differ from their
        // current class if they have been promoted since.
        $taken = Exam::withoutGlobalScopes()
            ->whereIn('id', ExamResult::where('student_id', $student->id)->select('exam_id'))
            ->where('academic_session_id', $sessionId)
            ->get()
            ->first(fn ($e) => self::normalize($e->name) === $key);

        if (! $taken) {
            return null;
        }

        $papers = Exam::withoutGlobalScopes()
            ->where('institute_id', $taken->institute_id)
            ->where('edu_class_id', $taken->edu_class_id)
            ->where('academic_session_id', $sessionId)
            ->where('status', '!=', 'cancelled')
            ->orderBy('exam_date')
            ->orderBy('subject')
            ->get()
            ->filter(fn ($e) => self::normalize($e->name) === $key)
            ->values();

        $results = ExamResult::whereIn('exam_id', $papers->pluck('id'))->get();
        $mine    = $results->where('student_id', $student->id)->keyBy('exam_id');

        $rows = $papers->map(function (Exam $paper) use ($mine) {
            $r = $mine[$paper->id] ?? null;

            return [
                'subject'  => $paper->subject,
                'date'     => $paper->exam_date,
                'max'      => (float) $paper->max_marks,
                'pass'     => (float) $paper->pass_marks,
                'obtained' => $r ? (float) $r->marks_obtained : null,
                'grade'    => $r?->grade,
                'result'   => $r?->result,
                'remarks'  => $r?->remarks,
            ];
        });

        $entered  = $rows->whereNotNull('obtained');
        $total    = (float) $entered->sum('obtained');
        $maxTotal = (float) $entered->sum('max');
        $pct      = $maxTotal > 0 ? round($total / $maxTotal * 100, 2) : 0.0;

        // Rank among classmates on the same papers; ties share a rank.
        $totals = $results->groupBy('student_id')->map(fn ($rs) => (float) $rs->sum('marks_obtained'));
        $rank   = $totals->filter(fn ($t) => $t > $total)->count() + 1;

        $attendance = Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->where('academic_session_id', $sessionId)
            ->get(['status']);
        $attended = $attendance->whereIn('status', ['present', 'late'])->count();

        return [
            'exam'       => trim($taken->name),
            'session'    => AcademicSession::find($sessionId),
            'class'      => $taken->eduClass()->withoutGlobalScopes()->first(),
            'rows'       => $rows,
            'total'      => $total,
            'max_total'  => $maxTotal,
            'percentage' => $pct,
            'grade'      => $entered->isEmpty() ? null : ExamResult::calcGrade($pct),
            'result'     => $entered->isEmpty() ? null : ($entered->contains(fn ($r) => $r['result'] !== 'pass') ? 'FAIL' : 'PASS'),
            'incomplete' => $entered->count() < $rows->count(),
            'rank'       => $entered->isEmpty() ? null : $rank,
            'class_size' => $totals->count(),
            'attendance' => $attendance->isEmpty() ? null : [
                'attended' => $attended,
                'total'    => $attendance->count(),
                'pct'      => round($attended / $attendance->count() * 100),
            ],
        ];
    }
}
