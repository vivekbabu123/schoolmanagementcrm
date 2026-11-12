<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\EduClass;
use App\Models\FeeCollection;
use App\Models\FeePayment;
use App\Models\User;
use App\Support\CsvExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Admin reports. Every report renders as a page and, with ?export=1,
// downloads the same rows as an Excel-friendly CSV.
class ReportController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    private function classes()
    {
        return EduClass::where('institute_id', $this->institute()->id)->orderBy('order')->orderBy('name')->get();
    }

    public function index()
    {
        return view('admin.reports.index', ['institute' => $this->institute()]);
    }

    // Overdue unpaid / partly-paid bills in the session being viewed.
    public function defaulters(Request $request, \App\Actions\RefreshLateFinesAction $refreshFines)
    {
        $institute = $this->institute();
        $refreshFines->execute($institute->id); // show today's fines, not last night's
        $classId   = $request->integer('edu_class_id') ?: null;

        $bills = FeeCollection::whereHas('feeStructure', fn ($q) => $q->where('institute_id', $institute->id))
            ->whereIn('status', ['pending', 'partial'])
            ->whereDate('due_date', '<', today())
            // Skip removed students; their history stays, but they are not on the call list.
            ->whereHas('student', fn ($q) => $q->whereNull('deleted_at')
                ->when($classId, fn ($q) => $q->where('edu_class_id', $classId)))
            ->with(['student.eduClass', 'student.section', 'student.guardian', 'feeStructure'])
            ->orderBy('due_date')
            ->get();

        if ($request->boolean('export')) {
            return CsvExport::download("fee_defaulters_{$institute->slug}_" . today()->format('Y-m-d') . '.csv',
                ['Student', 'Class', 'Section', 'Guardian', 'Guardian Phone', 'Guardian Email', 'Fee', 'Due Date', 'Days Overdue', 'Amount', 'Late Fine', 'Paid', 'Balance'],
                $bills->map(fn ($b) => [
                    $b->student->name,
                    $b->student->eduClass?->name,
                    $b->student->section?->name,
                    $b->student->guardian?->name,
                    $b->student->guardian?->phone,
                    $b->student->guardian?->email,
                    $b->feeStructure?->name,
                    $b->due_date->format('d-m-Y'),
                    (int) $b->due_date->diffInDays(today()),
                    (float) $b->amount,
                    (float) $b->fine_amount,
                    (float) $b->paid_amount,
                    $b->balance(),
                ])
            );
        }

        return view('admin.reports.defaulters', [
            'institute' => $institute,
            'classes'   => $this->classes(),
            'classId'   => $classId,
            'bills'     => $bills,
            'students'  => $bills->pluck('student_id')->unique()->count(),
            'due'       => $bills->sum(fn ($b) => $b->balance()),
        ]);
    }

    // Money actually received in a date range (cancelled payments excluded).
    // Not session-scoped: a day's cash-in spans whichever session a bill is in.
    public function collections(Request $request)
    {
        $institute = $this->institute();
        $from      = $this->date($request->input('from'), today());
        $to        = $this->date($request->input('to'), today());
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        $mode = array_key_exists((string) $request->input('mode'), FeePayment::MODES) ? $request->input('mode') : null;

        $payments = FeePayment::where('institute_id', $institute->id)
            ->active()
            ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->when($mode, fn ($q) => $q->where('payment_mode', $mode))
            ->with([
                'collection'              => fn ($q) => $q->withoutGlobalScopes(),
                'collection.feeStructure' => fn ($q) => $q->withoutGlobalScopes(),
                'collection.student.eduClass',
                'collectedBy',
            ])
            ->orderBy('paid_on')->orderBy('id')
            ->get();

        if ($request->boolean('export')) {
            return CsvExport::download("fee_collection_{$institute->slug}_{$from->format('Y-m-d')}_to_{$to->format('Y-m-d')}.csv",
                ['Date', 'Receipt No', 'Student', 'Class', 'Fee', 'Mode', 'Amount', 'Collected By', 'Remarks'],
                $payments->map(fn ($p) => [
                    $p->paid_on->format('d-m-Y'),
                    $p->receipt_number,
                    $p->collection?->student?->name,
                    $p->collection?->student?->eduClass?->name,
                    $p->collection?->feeStructure?->name,
                    $p->modeLabel(),
                    (float) $p->amount,
                    $p->collectedBy?->name,
                    $p->remarks,
                ])
            );
        }

        return view('admin.reports.collections', [
            'institute' => $institute,
            'from'      => $from,
            'to'        => $to,
            'mode'      => $mode,
            'payments'  => $payments,
            'total'     => (float) $payments->sum('amount'),
            'byMode'    => $payments->groupBy('payment_mode')->map(fn ($g) => (float) $g->sum('amount')),
        ]);
    }

    // Per-student attendance % over a date range, lowest first.
    public function attendance(Request $request)
    {
        $institute = $this->institute();
        $from      = $this->date($request->input('from'), today()->startOfMonth());
        $to        = $this->date($request->input('to'), today());
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        $classId   = $request->integer('edu_class_id') ?: null;
        $threshold = 75;

        $stats = Attendance::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('student', fn ($q) => $q->where('institute_id', $institute->id))
            ->when($classId, fn ($q) => $q->where('edu_class_id', $classId))
            ->selectRaw("student_id,
                SUM(status = 'present') AS present,
                SUM(status = 'late')    AS late,
                SUM(status = 'absent')  AS absent,
                SUM(status = 'excused') AS excused,
                COUNT(*)                AS total")
            ->groupBy('student_id')
            ->get();

        $students = User::withTrashed()->with(['eduClass', 'section'])
            ->where('role', Role::Student->value)
            ->whereIn('id', $stats->pluck('student_id'))
            ->get()->keyBy('id');

        $rows = $stats->map(function ($s) use ($students) {
            $attended = (int) $s->present + (int) $s->late;

            return [
                'student' => $students[$s->student_id] ?? null,
                'present' => (int) $s->present,
                'late'    => (int) $s->late,
                'absent'  => (int) $s->absent,
                'excused' => (int) $s->excused,
                'total'   => (int) $s->total,
                'pct'     => $s->total ? round($attended / $s->total * 100, 1) : 0,
            ];
        })->filter(fn ($r) => $r['student'])->sortBy([['pct', 'asc'], [fn ($a, $b) => strcmp($a['student']->name, $b['student']->name)]])->values();

        if ($request->boolean('export')) {
            return CsvExport::download("attendance_{$institute->slug}_{$from->format('Y-m-d')}_to_{$to->format('Y-m-d')}.csv",
                ['Student', 'Class', 'Section', 'Present', 'Late', 'Absent', 'Excused', 'Total Days', 'Attendance %'],
                $rows->map(fn ($r) => [
                    $r['student']->name,
                    $r['student']->eduClass?->name,
                    $r['student']->section?->name,
                    $r['present'], $r['late'], $r['absent'], $r['excused'], $r['total'], $r['pct'],
                ])
            );
        }

        return view('admin.reports.attendance', [
            'institute' => $institute,
            'classes'   => $this->classes(),
            'classId'   => $classId,
            'from'      => $from,
            'to'        => $to,
            'rows'      => $rows,
            'threshold' => $threshold,
            'below'     => $rows->where('pct', '<', $threshold)->count(),
        ]);
    }

    private function date(?string $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : $default->copy();
        } catch (\Throwable) {
            return $default->copy();
        }
    }
}
