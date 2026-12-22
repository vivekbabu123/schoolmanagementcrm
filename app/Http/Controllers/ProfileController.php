<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Support\Phone;

class ProfileController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;
        return view('profile.index', compact('user','institute'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'  => ['required','string','max:255'],
            // Admins need an email (password reset, institute contact);
            // students, parents and staff can sign in with Login ID / mobile.
            'email' => [($user->isAdmin() || $user->isSuperAdmin()) ? 'required' : 'nullable', 'email', Rule::unique('users','email')->ignore($user->id)],
            'phone' => ['nullable','string','max:20', Phone::rule()],
        ]);

        $user->update([
            'name'  => $request->name,
            'email' => $request->email ?: null,
            'phone' => Phone::normalize($request->phone),
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password'         => ['required','string','min:8','confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->forceFill(['password' => Hash::make($request->password), 'must_change_password' => false])->save();

        return back()->with('success', 'Password changed successfully.');
    }
}
