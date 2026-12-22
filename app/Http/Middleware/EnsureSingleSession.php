<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\DeviceSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Signs out a device that was pushed out by a newer login (over the
// institute's devices-per-user limit) or logged out by the SuperAdmin,
// and keeps each device's "last active" time fresh.
class EnsureSingleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! DeviceSessions::tracks($user)) {
            return $next($request);
        }

        $token = $request->session()->get(DeviceSessions::SESSION_KEY);

        // Logged in via a remember-me cookie, before devices were tracked,
        // or as another user in this session: a new login on this device.
        if ($token === null || $request->session()->get(DeviceSessions::SESSION_KEY.'_user') !== $user->id) {
            DeviceSessions::remember($request, $user, DeviceSessions::start($user, $request));

            return $next($request);
        }

        $device = DeviceSessions::current($user, $token);

        if (! $device) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'You were signed out of this device because your account was logged in on another device, or the administrator ended this session.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('login')->withErrors(['login' => $message]);
        }

        if ($device->last_seen_at === null || $device->last_seen_at->lt(now()->subMinute())) {
            $device->forceFill(['last_seen_at' => now(), 'ip_address' => $request->ip()])->save();
        }

        return $next($request);
    }
}
