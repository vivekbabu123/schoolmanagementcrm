<?php

namespace App\Http\Controllers\Admin;

use App\Actions\EnrollStudentAction;
use App\Actions\ImportUsersAction;
use App\Enums\Role;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportUsersRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\EduClass;
use App\Models\User;
use App\Support\CsvExport;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private function institute()
    {
        return Auth::user()->institute;
    }

    public function index(Request $request)
    {
        $institute = $this->institute();

        $query = User::where('institute_id', $institute->id)
            ->where('role', '!=', Role::Admin->value)
            ->with(['eduClass', 'section']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('name', 'like', "%$s%")
                ->orWhere('email', 'like', "%$s%")
                ->orWhere('username', 'like', "%$s%")
                ->orWhere('phone', 'like', '%'.(Phone::normalize($s) ?? $s).'%'));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total_teachers'  => User::where('institute_id', $institute->id)->where('role', Role::Teacher->value)->count(),
            'total_students'  => User::where('institute_id', $institute->id)->where('role', Role::Student->value)->count(),
            'total_employees' => User::where('institute_id', $institute->id)->where('role', Role::Employee->value)->count(),
            'total_guardians' => User::where('institute_id', $institute->id)->where('role', Role::Guardian->value)->count(),
        ];

        $classes = EduClass::where('institute_id', $institute->id)
            ->with('sections')->orderBy('order')->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'stats', 'institute', 'classes'));
    }

    public function export(Request $request)
    {
        $institute = $this->institute();

        $query = User::where('institute_id', $institute->id)
            ->where('role', '!=', Role::Admin->value)
            ->with(['eduClass', 'section']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->get();

        return CsvExport::download(
            'users_' . $institute->slug . '_' . now()->format('Y-m-d') . '.csv',
            ['Name', 'Login ID', 'Email', 'Phone', 'Role', 'Class', 'Section', 'Status', 'Joined'],
            $users->map(fn ($u) => [
                $u->name,
                $u->username,
                $u->email,
                $u->phone,
                $u->roleLabel(),
                $u->eduClass?->name ?? '',
                $u->section?->name ?? '',
                $u->status?->label() ?? 'Active',
                $u->created_at->format('d M Y'),
            ])
        );
    }

    public function import(ImportUsersRequest $request, ImportUsersAction $action)
    {
        $institute = $this->institute();
        $result    = $action->execute($institute, $request->file('file'));

        $msg = "{$result['imported']} user(s) imported.";
        if ($result['skipped']) $msg .= " {$result['skipped']} row(s) skipped (duplicate email or invalid role).";
        if ($result['invalid_phones']) $msg .= " {$result['invalid_phones']} invalid phone number(s) were left blank - add them from Edit User.";
        if ($result['over_limit']) $msg .= " {$result['over_limit']} row(s) not added because your {$institute->plan?->name} plan's limit is reached - upgrade to add them.";

        return redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function create()
    {
        $institute = $this->institute();
        $classes   = EduClass::where('institute_id', $institute->id)
            ->with('sections')->orderBy('order')->orderBy('name')->get();
        $guardians = User::where('institute_id', $institute->id)
            ->where('role', Role::Guardian->value)->orderBy('name')->get(['id','name','username','email','phone']);

        return view('admin.users.create', compact('classes', 'institute', 'guardians'));
    }

    public function store(StoreUserRequest $request, EnrollStudentAction $enrollAction)
    {
        $institute = $this->institute();

        $user = User::create([
            'institute_id'      => $institute->id,
            'guardian_id'       => $request->role === Role::Student->value ? $request->guardian_id : null,
            'name'              => $request->name,
            'username'          => $request->username, // null -> auto-generated
            'email'             => $request->email ?: null,
            'phone'             => Phone::normalize($request->phone),
            'password'          => Hash::make($request->password),
            // The admin knows this password - the user picks their own on first login.
            'must_change_password' => true,
            'role'              => $request->role,
            'status'            => Status::Active->value,
            // Admin-created accounts skip email verification - only the
            // public self-registration flow (RegisterController) needs it.
            'email_verified_at' => now(),
        ]);

        if ($request->role === Role::Student->value) {
            $enrollAction->execute($user, $request->edu_class_id, $request->section_id);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "\"{$request->name}\" added successfully. Login ID: {$user->username}"]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "\"{$request->name}\" added as " . ucfirst($request->role) . ". Login ID: {$user->username}");
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);

        $institute = $this->institute();

        return view('admin.users.edit', [
            'user'      => $user->load(['eduClass', 'section', 'guardian', 'children.eduClass']),
            'institute' => $institute,
            'classes'   => EduClass::where('institute_id', $institute->id)->with('sections')->orderBy('order')->orderBy('name')->get(),
            'guardians' => User::where('institute_id', $institute->id)->where('role', Role::Guardian->value)
                               ->orderBy('name')->get(['id', 'name', 'username', 'email', 'phone']),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, EnrollStudentAction $enroll)
    {
        $this->authorize('update', $user);

        $data = $request->validated();

        $user->update([
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => ($data['email'] ?? null) ?: null,
            'phone'    => Phone::normalize($data['phone'] ?? null),
        ]);

        if ($user->isStudent()) {
            $user->update(['guardian_id' => $data['guardian_id'] ?? null]);

            $classId   = isset($data['edu_class_id']) ? (int) $data['edu_class_id'] : null;
            $sectionId = isset($data['section_id']) ? (int) $data['section_id'] : null;

            // Goes through the enrollment action so the current-session
            // enrollment row and the users.edu_class_id cache stay in step.
            if ($classId !== $user->edu_class_id || $sectionId !== $user->section_id) {
                $enroll->execute($user, $classId, $sectionId);
            }
        }

        return redirect()->route('admin.users.index')->with('success', "{$user->name} updated successfully.");
    }

    // Admin sets a new password for someone who can't use "forgot password"
    // (no email access - common for students and parents).
    public function resetPassword(Request $request, User $user)
    {
        $this->authorize('update', $user);

        $request->validate(['password' => ['required', 'string', 'min:8', 'confirmed']]);

        $user->forceFill(['password' => $request->password, 'must_change_password' => true, 'remember_token' => null])->save();

        // Sign them out of any device still logged in with the old password.
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('success', "Password for {$user->name} has been reset. Share it with them - they'll be asked to set their own when they log in.");
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User removed successfully.');
    }
}
