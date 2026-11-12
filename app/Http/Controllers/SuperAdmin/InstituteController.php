<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\Institute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InstituteController extends Controller
{
    public function index(Request $request)
    {
        $query = Institute::withCount(['admins', 'teachers', 'students', 'employees']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $institutes = $query->latest()->paginate(10)->withQueryString();

        return view('superadmin.institutes.index', compact('institutes'));
    }

    public function show(Institute $institute)
    {
        $institute->loadCount(['admins', 'teachers', 'students', 'employees', 'guardians']);
        $admins = $institute->admins()->latest()->get();

        return view('superadmin.institutes.show', compact('institute', 'admins'));
    }

    public function edit(Institute $institute)
    {
        return view('superadmin.institutes.edit', compact('institute'));
    }

    public function update(Request $request, Institute $institute)
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'type'   => ['required', 'in:school,college,coaching,university'],
            'email'  => ['required', 'email', Rule::unique('institutes', 'email')->ignore($institute->id)],
            'phone'  => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $institute->update($data);

        return redirect()
            ->route('superadmin.institutes.show', $institute)
            ->with('success', 'Institute updated successfully!');
    }

    // Approves a newly self-registered institute, moving it out of
    // "pending" so its admin can actually use the dashboard.
    public function approve(Institute $institute)
    {
        abort_unless($institute->status === Status::Pending, 404);

        $institute->update(['status' => Status::Active->value]);

        return back()->with('success', "\"{$institute->name}\" approved and is now live.");
    }

    // One-click block/unblock from the list or detail page, instead of
    // making SuperAdmin open the full Edit form just to flip this.
    public function toggleStatus(Institute $institute)
    {
        $newStatus = $institute->isActive() ? Status::Inactive : Status::Active;
        $institute->update(['status' => $newStatus->value]);

        $message = $newStatus === Status::Active
            ? "\"{$institute->name}\" is now active. Their staff and students can log in again."
            : "\"{$institute->name}\" has been blocked. Their staff and students can no longer log in.";

        return back()->with('success', $message);
    }

    public function destroy(Institute $institute)
    {
        // Several tables are reachable from Institute through two different
        // FK paths with different ON DELETE actions - e.g. fee_structures
        // cascades directly from institute_id, but also gets edu_class_id
        // SET NULL when edu_classes cascades from the same institute, and
        // gets academic_session_id SET NULL when academic_sessions cascades
        // too. MySQL/InnoDB rejects a single DELETE that would reach the
        // same row through mismatched cascade actions ("diamond" cascade).
        // Deleting edu_classes and academic_sessions explicitly first
        // resolves every one of those SET NULL columns up front, so the
        // final institute delete only ever sees plain single-path cascades.
        DB::transaction(function () use ($institute) {
            EduClass::where('institute_id', $institute->id)->delete();
            AcademicSession::where('institute_id', $institute->id)->delete();
            $institute->delete();
        });

        return redirect()
            ->route('superadmin.institutes.index')
            ->with('success', 'Institute deleted successfully!');
    }
}
