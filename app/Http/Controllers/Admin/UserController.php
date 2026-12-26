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
use App\Models\Section;
use App\Models\User;
use App\Support\CsvExport;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
            ->with(['eduClass', 'section', 'children:id,name,guardian_id']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('name', 'like', "%$s%")
                ->orWhere('email', 'like', "%$s%")
                ->orWhere('username', 'like', "%$s%")
                ->orWhere('admission_no', 'like', "%$s%")
                ->orWhere('father_name', 'like', "%$s%")
                ->orWhere('phone', 'like', '%'.(Phone::normalize($s) ?? $s).'%'));
        }

        // Sidebar "Teachers", "Students"... open this list on that role.
        $role = in_array($request->role, StoreUserRequest::CREATABLE_ROLES, true) ? Role::from($request->role) : null;
        if ($role) {
            $query->where('role', $role->value);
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

        // "Class teacher of 5, 6-A" for the teachers on this page.
        $teacherIds = $users->filter(fn ($u) => $u->role === Role::Teacher)->pluck('id');
        $classTeacherOf = $teacherIds->isEmpty() ? collect() : EduClass::whereIn('class_teacher_id', $teacherIds)->get(['name', 'class_teacher_id'])
            ->map(fn ($c) => [$c->class_teacher_id, $c->name])
            ->concat(Section::with('eduClass:id,name')->whereIn('class_teacher_id', $teacherIds)->get()
                ->map(fn ($s) => [$s->class_teacher_id, ($s->eduClass?->name ? $s->eduClass->name.'-' : '').$s->name]))
            ->groupBy(0)->map(fn ($rows) => $rows->pluck(1)->implode(', '));

        return view('admin.users.index', compact('users', 'stats', 'institute', 'classes', 'role', 'classTeacherOf'));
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
        $isStudent = $request->role === Role::Student->value;

        DB::beginTransaction();

        // A student's parent: picked from the list, or found / created from
        // the parent's mobile in the same admission form.
        [$guardianId, $parentNote] = $isStudent ? $this->resolveParent($request, $institute) : [null, ''];

        $user = User::create(array_merge($this->profileData($request, $institute), [
            'institute_id'      => $institute->id,
            'guardian_id'       => $guardianId,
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
        ]));

        if ($isStudent) {
            $enrollAction->execute($user, $request->edu_class_id ? (int) $request->edu_class_id : null, $request->section_id ? (int) $request->section_id : null);

            // Admitted from an admission enquiry
            if ($request->filled('enquiry_id') && ($enquiry = \App\Models\Enquiry::find((int) $request->enquiry_id))) {
                $enquiry->addNote("Admitted as {$user->name} ({$user->username})", $request->user());
                $enquiry->forceFill(['status' => 'admitted', 'admitted_user_id' => $user->id, 'next_follow_up' => null])->save();
            }
        }

        DB::commit();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "\"{$user->name}\" added successfully. Login ID: {$user->username}{$parentNote}"]);
        }

        // Back to the list the "Add" drawer was opened from.
        $listRole = in_array($request->input('list_role'), StoreUserRequest::CREATABLE_ROLES, true) ? $request->input('list_role') : null;

        return redirect()->route('admin.users.index', array_filter(['role' => $listRole]))
            ->with('success', "\"{$user->name}\" added as " . $user->roleLabel() . ". Login ID: {$user->username}.{$parentNote}");
    }

    // Only the fields that belong to this role.
    private function profileData(Request $request, $institute, ?User $user = null): array
    {
        $role = $user?->role->value ?? $request->role;

        return match ($role) {
            Role::Student->value => [
                'admission_no'  => $request->admission_no ?: ($user?->admission_no ?? $this->nextAdmissionNo($institute->id)),
                'roll_no'       => $request->roll_no ?: null,
                'date_of_birth' => $request->date_of_birth ?: null,
                'gender'        => $request->gender ?: null,
                'father_name'   => $request->father_name ?: null,
                'mother_name'   => $request->mother_name ?: null,
                'address'       => $request->address ?: null,
            ],
            Role::Teacher->value  => ['subject' => $request->subject ?: null, 'gender' => $request->gender ?: null],
            Role::Employee->value => ['designation' => $request->designation ?: null, 'gender' => $request->gender ?: null],
            Role::Guardian->value => ['address' => $request->address ?: null],
            default               => [],
        };
    }

    // 1001, 1002... continuing from the highest numeric admission number.
    private function nextAdmissionNo(int $instituteId): string
    {
        $max = User::withTrashed()->where('institute_id', $instituteId)
            ->whereRaw("admission_no REGEXP '^[0-9]+$'")
            ->max(DB::raw('CAST(admission_no AS UNSIGNED)'));

        return (string) max(1001, (int) $max + 1);
    }

    // [guardian id, note for the success message]
    private function resolveParent(Request $request, $institute): array
    {
        if ($request->filled('guardian_id')) {
            return [(int) $request->guardian_id, ''];
        }

        $phone = Phone::normalize($request->parent_phone);
        if (! $phone) {
            return [null, ''];
        }

        $parent = User::where('institute_id', $institute->id)
            ->where('role', Role::Guardian->value)
            ->where('phone', $phone)
            ->first();

        if ($parent) {
            return [$parent->id, " Linked to parent {$parent->name} ({$parent->username})."];
        }

        $parent = User::create([
            'institute_id'         => $institute->id,
            'name'                 => $request->father_name ?: ($request->mother_name ?: 'Parent of '.$request->name),
            'phone'                => $phone,
            'address'              => $request->address ?: null,
            'password'             => Hash::make($request->password),
            'must_change_password' => true,
            'role'                 => Role::Guardian->value,
            'status'               => Status::Active->value,
            'email_verified_at'    => now(),
        ]);

        return [$parent->id, " Parent account created for {$parent->name} - Login ID {$parent->username}, same starting password."];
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

        $user->update(array_merge($this->profileData($request, $this->institute(), $user), [
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => ($data['email'] ?? null) ?: null,
            'phone'    => Phone::normalize($data['phone'] ?? null),
        ]));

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
        \App\Models\UserDevice::where('user_id', $user->id)->delete();

        return back()->with('success', "Password for {$user->name} has been reset. Share it with them - they'll be asked to set their own when they log in.");
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User removed successfully.');
    }
}
