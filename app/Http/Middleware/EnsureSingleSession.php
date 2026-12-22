<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SingleSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Signs out a session whose login has since been taken over by another
// device (newest login wins - see App\Support\SingleSession).
class EnsureSingleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->session_token || ! SingleSession::appliesTo($user)) {
            return $next($request);
        }

        $sessionToken = $request->session()->get(SingleSession::SESSION_KEY);

        // Logged back in from this device's own "remember me" cookie (only
        // the newest login's cookie still works): adopt the current token.
        if ($sessionToken === null && Auth::viaRemember()) {
            $request->session()->put(SingleSession::SESSION_KEY, $user->session_token);

            return $next($request);
        }

        if (! hash_equals($user->session_token, (string) $sessionToken)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'You were signed out because your account was logged in on another device.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('login')->withErrors(['login' => $message]);
        }

        return $next($request);
    }
}
