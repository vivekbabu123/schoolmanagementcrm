<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const CREATABLE_ROLES = [
        Role::Teacher->value,
        Role::Student->value,
        Role::Employee->value,
        Role::Guardian->value,
    ];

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
            $query->where(fn($q) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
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

        $filename = 'users_' . $institute->slug . '_' . now()->format('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($users) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Email', 'Role', 'Class', 'Section', 'Status', 'Joined']);
            foreach ($users as $u) {
                fputcsv($handle, [
                    $u->name,
                    $u->email,
                    ucfirst($u->role),
                    $u->eduClass?->name ?? '',
                    $u->section?->name ?? '',
                    ucfirst($u->status ?? 'active'),
                    $u->created_at->format('d M Y'),
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $institute = $this->institute();
        $handle    = fopen($request->file('file')->getPathname(), 'r');
        fgetcsv($handle); // skip header

        $imported = 0;
        $skipped  = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) { $skipped++; continue; }

            [$name, $email, $role] = $row;
            $password = $row[3] ?? 'password@123';

            $role  = strtolower(trim($role));
            $email = strtolower(trim($email));

            if (!in_array($role, self::CREATABLE_ROLES)) { $skipped++; continue; }
            if (User::where('email', $email)->exists()) { $skipped++; continue; }

            User::create([
                'institute_id' => $institute->id,
                'name'         => trim($name),
                'email'        => $email,
                'role'         => $role,
                'password'     => Hash::make($password),
                'status'       => Status::Active->value,
            ]);
            $imported++;
        }

        fclose($handle);

        $msg = "$imported user(s) imported.";
        if ($skipped) $msg .= " $skipped row(s) skipped (duplicate email or invalid role).";

        return redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function create()
    {
        $institute = $this->institute();
        $classes   = EduClass::where('institute_id', $institute->id)
            ->with('sections')->orderBy('order')->orderBy('name')->get();
        $guardians = User::where('institute_id', $institute->id)
            ->where('role', Role::Guardian->value)->orderBy('name')->get(['id','name','email']);

        return view('admin.users.create', compact('classes', 'institute', 'guardians'));
    }

    public function store(Request $request)
    {
        $institute = $this->institute();

        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'unique:users,email'],
            'password'     => ['required', 'string', 'min:8'],
            'role'         => ['required', Rule::in(self::CREATABLE_ROLES)],
            'edu_class_id' => ['nullable', 'exists:edu_classes,id'],
            'section_id'   => ['nullable', 'exists:sections,id'],
            'guardian_id'  => ['nullable', 'exists:users,id'],
        ]);

        User::create([
            'institute_id' => $institute->id,
            'edu_class_id' => $request->role === Role::Student->value ? $request->edu_class_id : null,
            'section_id'   => $request->role === Role::Student->value ? $request->section_id : null,
            'guardian_id'  => $request->role === Role::Student->value ? $request->guardian_id : null,
            'name'         => $request->name,
            'email'        => $request->email,
            'password'     => Hash::make($request->password),
            'role'         => $request->role,
            'status'       => Status::Active->value,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "\"{$request->name}\" added successfully."]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "\"{$request->name}\" added as " . ucfirst($request->role) . ".");
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User removed successfully.');
    }
}
