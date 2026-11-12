<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailVerificationController extends Controller
{
    // Holding page shown after registration until the account clears both
    // gates AuthController::login() checks: verified email, and (for
    // institute-tied accounts) an approved institute.
    public function notice()
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail() && (! $user->institute || $user->institute->isActive())) {
            return redirect($user->dashboardRoute());
        }

        return view('auth.verify-notice', ['user' => $user]);
    }

    public function send(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Verification link sent! Please check your inbox.');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('verification.notice')->with('success', 'Email verified successfully!');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->checkEmailOtp($request->code)) {
            return back()->withErrors(['code' => 'That code is incorrect or has expired.']);
        }

        $user->markEmailAsVerified();
        $user->clearEmailOtp();

        return redirect()->route('verification.notice')->with('success', 'Email verified successfully!');
    }
}
