<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ReportCard;
use Illuminate\Http\Request;

// Printable report card for one exam (all its subject papers), shared by
// admin, student and guardian. ?session=<id>&exam=<name>
class ReportCardController extends Controller
{
    public function show(Request $request, User $student)
    {
        $this->authorize('viewReportCard', $student);

        $data = $request->validate([
            'session' => ['nullable', 'integer'],
            'exam'    => ['required', 'string', 'max:255'],
        ]);

        $card = ReportCard::build($student, isset($data['session']) ? (int) $data['session'] : null, $data['exam']);

        abort_if($card === null, 404, 'No results found for this exam.');

        $student->load(['section', 'guardian']);

        return view('reports.report-card', [
            'student'   => $student,
            'institute' => $student->institute,
            'card'      => $card,
        ]);
    }
}
