<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // SuperAdmin sirf institute ka Admin assign karta hai
    public function store(Request $request, Institute $institute)
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', Rule::in([Role::Admin->value])],
        ]);

        User::create([
            'institute_id'      => $institute->id,
            'name'              => $request->name,
            'email'             => $request->email,
            'password'          => Hash::make($request->password),
            'must_change_password' => true,
            'role'              => Role::Admin->value,
            'status'            => Status::Active->value,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('superadmin.institutes.show', $institute)
            ->with('success', "Admin \"{$request->name}\" added to {$institute->name} successfully!");
    }

    public function destroy(Institute $institute, User $user)
    {
        if ($user->institute_id !== $institute->id) {
            abort(403);
        }

        $user->delete();

        return redirect()
            ->route('superadmin.institutes.show', $institute)
            ->with('success', 'Admin removed from institute.');
    }

    // Lets SuperAdmin regain control of an institute (e.g. the admin is
    // locked out or unresponsive) without deleting and recreating the account.
    public function updatePassword(Request $request, Institute $institute, User $user)
    {
        if ($user->institute_id !== $institute->id) {
            abort(403);
        }

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->forceFill(['password' => Hash::make($request->password), 'must_change_password' => true])->save();

        return redirect()
            ->route('superadmin.institutes.show', $institute)
            ->with('success', "Password updated for \"{$user->name}\".");
    }
}
