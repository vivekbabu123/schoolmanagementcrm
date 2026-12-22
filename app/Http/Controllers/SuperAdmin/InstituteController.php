<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\DeleteInstituteAction;
use App\Enums\Role;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\UserDevice;
use App\Support\DeviceSessions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InstituteController extends Controller
{
    public function index(Request $request)
    {
        $query = Institute::with('plan')->withCount([
            'students',
            'users as staff_count' => fn ($q) => $q->whereIn('role', [Role::Teacher->value, Role::Employee->value]),
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('receipt_prefix', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"));
        }

        $institutes = $query->latest()->paginate(10)->withQueryString();

        // Devices logged in right now, per institute.
        $online = UserDevice::live()
            ->join('users', 'users.id', '=', 'user_devices.user_id')
            ->whereIn('users.institute_id', $institutes->pluck('id'))
            ->groupBy('users.institute_id')
            ->selectRaw('users.institute_id, COUNT(*) AS total')
            ->pluck('total', 'institute_id');

        $plans = Plan::orderByRaw('max_students IS NULL')->orderBy('max_students')->get();

        return view('superadmin.institutes.index', compact('institutes', 'online', 'plans'));
    }

    public function show(Institute $institute)
    {
        $institute->load('plan')->loadCount(['admins', 'teachers', 'students', 'employees', 'guardians']);
        $admins = $institute->admins()->latest()->get();
        $plans  = Plan::orderByRaw('max_students IS NULL')->orderBy('max_students')->get();

        return view('superadmin.institutes.show', compact('institute', 'admins', 'plans'));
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

        $institute->fill($data);
        if ($institute->isActive()) {
            $institute->startPlanClock();
        }
        $institute->save();

        return redirect()
            ->route('superadmin.institutes.show', $institute)
            ->with('success', 'Institute updated successfully!');
    }

    // Approves a newly self-registered institute, moving it out of
    // "pending" so its admin can actually use the dashboard.
    public function approve(Institute $institute)
    {
        abort_unless($institute->status === Status::Pending, 404);

        $institute->status = Status::Active;
        $institute->startPlanClock(); // free trial runs from approval, not sign-up
        $institute->save();

        $until = $institute->plan_expires_at ? ' '.$institute->plan?->name.' plan valid till '.$institute->plan_expires_at->format('d M Y').'.' : '';

        return back()->with('success', "\"{$institute->name}\" approved and is now live.{$until}");
    }

    // One-click block/unblock from the list or detail page, instead of
    // making SuperAdmin open the full Edit form just to flip this.
    public function toggleStatus(Institute $institute)
    {
        $newStatus = $institute->isActive() ? Status::Inactive : Status::Active;
        $institute->status = $newStatus;
        if ($newStatus === Status::Active) {
            $institute->startPlanClock();
        }
        $institute->save();

        if ($newStatus === Status::Inactive) {
            DeviceSessions::signOutInstitute($institute->id);
        }

        $message = $newStatus === Status::Active
            ? "\"{$institute->name}\" is now active. Their staff and students can log in again."
            : "\"{$institute->name}\" has been blocked. Their staff and students can no longer log in.";

        return back()->with('success', $message);
    }

    // Put an institute on a plan and/or set when it ends (blank = never
    // expires; renewing an expired institute unlocks it at once). From the
    // list's "Edit plan & limits" it also sets devices per user and optional
    // student/staff caps that override the plan's (blank = the plan's).
    public function updatePlan(Request $request, Institute $institute)
    {
        $data = $request->validate([
            'plan_id'         => ['required', 'exists:plans,id'],
            'plan_expires_at' => ['nullable', 'date'],
            'max_devices'     => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'student_limit'   => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'staff_limit'     => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
        ], [], [
            'max_devices'   => 'devices per user',
            'student_limit' => 'student limit',
            'staff_limit'   => 'staff limit',
        ]);

        $institute->update($data);
        $institute->load('plan');

        $until = $institute->plan_expires_at ? 'valid till '.$institute->plan_expires_at->format('d M Y') : 'with no expiry';

        return back()->with('success', "\"{$institute->name}\" is now on the {$institute->plan->name} plan, {$until}.");
    }

    // Signs every user of this institute out of every device.
    public function logoutAll(Institute $institute)
    {
        $count = DeviceSessions::signOutInstitute($institute->id);

        return back()->with('success', $count
            ? "Signed out {$count} ".str('device')->plural($count)." of \"{$institute->name}\"."
            : "No one from \"{$institute->name}\" is logged in.");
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
