<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\PromoteStudentsAction;
use App\Actions\StartNewAcademicSessionAction;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PromoteStudentsRequest;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $institute = Auth::user()->institute;

        $classes = EduClass::where('institute_id', $institute->id)
            ->with('sections')->orderBy('order')->orderBy('name')->get();

        $targetSessions = AcademicSession::where('institute_id', $institute->id)
            ->where('is_current', false)->orderByDesc('start_date')->get();

        $sourceClassId   = $request->integer('class_id') ?: null;
        $sourceSectionId = $request->integer('section_id') ?: null;
        $sourceClass     = $sourceClassId ? $classes->firstWhere('id', $sourceClassId) : null;

        $students = collect();
        if ($sourceClass) {
            $studentsQuery = User::where('institute_id', $institute->id)
                ->where('role', Role::Student->value)
                ->where('edu_class_id', $sourceClassId);

            if ($sourceSectionId) {
                $studentsQuery->where('section_id', $sourceSectionId);
            }

            $students = $studentsQuery->orderBy('name')->get(['id', 'name', 'email']);
        }

        return view('admin.promotion.index', compact(
            'institute', 'classes', 'targetSessions',
            'sourceClass', 'sourceClassId', 'sourceSectionId', 'students'
        ));
    }

    public function store(PromoteStudentsRequest $request, PromoteStudentsAction $promote, StartNewAcademicSessionAction $startSession)
    {
        $targetSession = AcademicSession::where('institute_id', Auth::user()->institute_id)
            ->findOrFail($request->academic_session_id);

        $count = $promote->execute(
            $targetSession,
            $request->student_ids,
            (int) $request->target_edu_class_id,
            $request->target_section_id ? (int) $request->target_section_id : null
        );

        $startSession->execute($targetSession);

        return redirect()->route('admin.promotion.index')
            ->with('success', "{$count} student(s) promoted into {$targetSession->label}. {$targetSession->label} is now the current session.");
    }
}
