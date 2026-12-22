<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

// "Set your own password" screen shown on first login after an admin
// created the account or reset its password (see EnsurePasswordChanged).
class ForcePasswordChangeController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        if (! $user->must_change_password) {
            return redirect($user->dashboardRoute());
        }

        return view('auth.force-password', ['user' => $user]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'Choose a new password - not the one you were given.']);
        }

        $user->forceFill([
            'password'             => $request->password, // hashed by the model cast
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect($user->dashboardRoute())->with('success', 'Your new password is set.');
    }
}
