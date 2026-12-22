<?php

namespace App\Http\Controllers;

use App\Enums\Status;
use App\Models\User;
use App\Support\LoginId;
use App\Support\Phone;
use App\Support\DeviceSessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardRoute());
        }

        return view('auth.login');
    }

    // One box takes an email, a Login ID (users.username) or a mobile
    // number - students and parents often have no email at all.
    public function login(Request $request)
    {
        $request->validate([
            'login'    => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], ['login' => 'email / Login ID / mobile']);

        $result = $this->findUser(trim($request->login), $request->password);

        if ($result === 'ambiguous') {
            return back()->withErrors([
                'login' => 'More than one account uses this mobile number with this password. Please log in with your Login ID instead.',
            ])->onlyInput('login');
        }

        if ($result instanceof User) {
            // Checked before logging in, so a refused attempt never signs
            // the account out of the device it is already on.
            if (!$result->isActive()) {
                return back()->withErrors(['login' => 'Your account has been deactivated. Contact admin.'])->onlyInput('login');
            }

            if ($result->institute && $result->institute->status === Status::Inactive) {
                return back()->withErrors(['login' => 'Your institute has been blocked. Contact the platform administrator.'])->onlyInput('login');
            }

            // Registers this device; over the institute's devices-per-user
            // limit, the least recently used device is signed out.
            $token = DeviceSessions::start($result, $request);

            Auth::login($result, $request->boolean('remember'));
            $request->session()->regenerate();

            if ($token) {
                DeviceSessions::remember($request, $result, $token);
            }

            $user = Auth::user();

            // Unverified email or a still-pending institute don't block login
            // outright (the verification link itself requires an authenticated
            // session) - they land on a holding page instead.
            if (!$user->hasVerifiedEmail() || ($user->institute && !$user->institute->isActive())) {
                return redirect()->route('verification.notice');
            }

            return redirect($user->dashboardRoute());
        }

        return back()->withErrors(['login' => 'These credentials do not match our records.'])->onlyInput('login');
    }

    // The user these credentials belong to, 'ambiguous' when a shared family
    // mobile matches more than one account with the same password, or null.
    private function findUser(string $login, string $password): User|string|null
    {
        $matches = fn (?User $u) => $u && Hash::check($password, $u->password) ? $u : null;

        if (str_contains($login, '@')) {
            return $matches(User::where('email', $login)->first());
        }

        $byLoginId = User::where('username', LoginId::normalize($login))->first();
        if ($byLoginId) {
            return $matches($byLoginId);
        }

        $phone = Phone::normalize($login);
        if (! $phone) {
            return null;
        }

        // A parent and child often share one number: the password decides
        // which account is meant.
        $found = User::where('phone', $phone)->get()
            ->filter(fn (User $u) => Hash::check($password, $u->password));

        return match ($found->count()) {
            0       => null,
            1       => $found->first(),
            default => 'ambiguous',
        };
    }

    public function logout(Request $request)
    {
        DeviceSessions::end($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
