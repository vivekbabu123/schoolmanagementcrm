<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\DeleteInstituteAction;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Institute;
use Illuminate\Http\Request;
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

    public function destroy(Institute $institute, DeleteInstituteAction $action)
    {
        $name = $institute->name;

        $action->execute($institute);

        return redirect()
            ->route('superadmin.institutes.index')
            ->with('success', "\"{$name}\" and all of its users, records and files were permanently deleted.");
    }
}
