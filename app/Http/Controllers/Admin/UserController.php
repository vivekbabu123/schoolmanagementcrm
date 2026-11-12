<?php

namespace App\Http\Controllers\Admin;

use App\Actions\EnrollStudentAction;
use App\Actions\ImportUsersAction;
use App\Enums\Role;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportUsersRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\EduClass;
use App\Models\User;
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
                    $u->roleLabel(),
                    $u->eduClass?->name ?? '',
                    $u->section?->name ?? '',
                    $u->status?->label() ?? 'Active',
                    $u->created_at->format('d M Y'),
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(ImportUsersRequest $request, ImportUsersAction $action)
    {
        $institute = $this->institute();
        $result    = $action->execute($institute, $request->file('file'));

        $msg = "{$result['imported']} user(s) imported.";
        if ($result['skipped']) $msg .= " {$result['skipped']} row(s) skipped (duplicate email or invalid role).";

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

    public function store(StoreUserRequest $request, EnrollStudentAction $enrollAction)
    {
        $institute = $this->institute();

        $user = User::create([
            'institute_id'      => $institute->id,
            'guardian_id'       => $request->role === Role::Student->value ? $request->guardian_id : null,
            'name'              => $request->name,
            'email'             => $request->email,
            'password'          => Hash::make($request->password),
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
