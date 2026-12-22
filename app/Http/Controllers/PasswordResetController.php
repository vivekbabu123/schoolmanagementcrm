<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

// Self-service "forgot password" via an emailed reset link (Laravel's
// password broker + password_reset_tokens table). Users without a usable
// email are reset by their admin from Edit User instead.
class PasswordResetController extends Controller
{
    public function request()
    {
        return Auth::check() ? redirect(Auth::user()->dashboardRoute()) : view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Same answer whether or not the email exists (or was throttled), so
        // the form can't be used to discover who has an account.
        return back()->with('success', 'If an account exists for that email, a password reset link has been sent. Please check your inbox (and spam folder).');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => $password,   // hashed by the model cast
                    'must_change_password' => false, // they chose it themselves
                    'remember_token' => Str::random(60),
                ])->save();

                // Sign the account out everywhere else (lost/stolen device case).
                DB::table('sessions')->where('user_id', $user->id)->delete();
                \App\Models\UserDevice::where('user_id', $user->id)->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Your password has been reset. Please sign in with your new password.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.']);
    }
}
