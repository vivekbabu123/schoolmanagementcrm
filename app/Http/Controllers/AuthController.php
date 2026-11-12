<?php

namespace App\Http\Controllers;

use App\Enums\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            if (!$user->isActive()) {
                Auth::logout();
                return back()->withErrors(['email' => 'Your account has been deactivated. Contact admin.'])->onlyInput('email');
            }

            if ($user->institute && $user->institute->status === Status::Inactive) {
                Auth::logout();
                return back()->withErrors(['email' => 'Your institute has been blocked. Contact the platform administrator.'])->onlyInput('email');
            }

            // Unverified email or a still-pending institute don't block login
            // outright (the verification link itself requires an authenticated
            // session) - they land on a holding page instead.
            if (!$user->hasVerifiedEmail() || ($user->institute && !$user->institute->isActive())) {
                return redirect()->route('verification.notice');
            }

            return redirect($user->dashboardRoute());
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
