<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// Tracks every logged-in device (user_devices) and caps how many one
// account may use at once: the institute's "devices per user" (default 1).
// When a login goes over the cap, the least recently used device is
// signed out on its next click - see EnsureSingleSession.
class DeviceSessions
{
    public const SESSION_KEY = 'device_token';

    public static function enabled(): bool
    {
        return (bool) config('auth.single_session', true);
    }

    // The SuperAdmin is never tracked or limited.
    public static function tracks(User $user): bool
    {
        return ! $user->isSuperAdmin();
    }

    // Roles in auth.single_session_exempt_roles (admins by default) may use
    // any number of devices; they are still listed on Live sessions.
    public static function limitApplies(User $user): bool
    {
        return self::enabled()
            && self::tracks($user)
            && ! in_array($user->role->value, (array) config('auth.single_session_exempt_roles', []), true);
    }

    public static function limitFor(User $user): int
    {
        return max(1, (int) ($user->institute?->max_devices ?? 1));
    }

    // Registers this device. Call before Auth::login() and put the returned
    // token in the session after it is regenerated. Null = not tracked.
    public static function start(User $user, Request $request): ?string
    {
        if (! self::tracks($user)) {
            return null;
        }

        // Timed-out sessions no longer count.
        UserDevice::where('user_id', $user->id)
            ->where('last_seen_at', '<', now()->subMinutes((int) config('session.lifetime', 120)))
            ->delete();

        if (self::limitApplies($user)) {
            $others = UserDevice::where('user_id', $user->id)->orderByDesc('last_seen_at')->orderByDesc('id')->get();
            $over   = $others->slice(self::limitFor($user) - 1);

            if ($over->isNotEmpty()) {
                self::signOut($over);
            }
        }

        $token = Str::random(60);

        UserDevice::create([
            'user_id'      => $user->id,
            'token'        => hash('sha256', $token),
            'ip_address'   => $request->ip(),
            'user_agent'   => Str::limit((string) $request->userAgent(), 500, ''),
            'logged_in_at' => now(),
            'last_seen_at' => now(),
        ]);

        return $token;
    }

    // Keeps the device token, and whose it is, in the session.
    public static function remember(Request $request, User $user, ?string $token): void
    {
        $request->session()->put(self::SESSION_KEY, $token);
        $request->session()->put(self::SESSION_KEY.'_user', $user->id);
    }

    // The device row behind the current session, if it still exists.
    public static function current(User $user, ?string $token): ?UserDevice
    {
        return $token === null ? null : UserDevice::where('user_id', $user->id)
            ->where('token', hash('sha256', $token))
            ->first();
    }

    // Normal logout from this device.
    public static function end(Request $request): void
    {
        $token = $request->session()->get(self::SESSION_KEY);

        if ($token !== null) {
            UserDevice::where('token', hash('sha256', (string) $token))->delete();
        }
    }

    // Signs these devices out (on their next click). Also drops the users'
    // remember-me token so a signed-out device can't log itself back in.
    public static function signOut(Collection|UserDevice $devices): int
    {
        $devices = $devices instanceof UserDevice ? collect([$devices]) : $devices;

        if ($devices->isEmpty()) {
            return 0;
        }

        User::withoutGlobalScopes()->whereIn('id', $devices->pluck('user_id')->unique())->update(['remember_token' => null]);

        return UserDevice::whereIn('id', $devices->pluck('id'))->delete();
    }

    public static function signOutInstitute(int $instituteId): int
    {
        return self::signOut(UserDevice::whereIn('user_id',
            User::withoutGlobalScopes()->where('institute_id', $instituteId)->select('id')
        )->get());
    }
}
