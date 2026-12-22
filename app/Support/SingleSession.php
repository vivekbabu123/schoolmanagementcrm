<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

// "One account, one device": a new login takes over and every other
// device is signed out on its next click. See EnsureSingleSession.
class SingleSession
{
    public const SESSION_KEY = 'single_session_token';

    public static function enabled(): bool
    {
        return (bool) config('auth.single_session', true);
    }

    // Admins and superadmins typically work from several devices at once, so
    // their roles (auth.single_session_exempt_roles) may stay on many devices.
    public static function appliesTo(User $user): bool
    {
        return self::enabled()
            && ! in_array($user->role->value, (array) config('auth.single_session_exempt_roles', []), true);
    }

    // Call just before Auth::login(). Rotates the token other sessions are
    // checked against, and the remember-me token so another device's
    // "remember me" cookie can't quietly log it back in.
    public static function claim(User $user): string
    {
        $token = Str::random(60);

        $user->forceFill(['session_token' => $token, 'remember_token' => null])->saveQuietly();

        return $token;
    }
}
