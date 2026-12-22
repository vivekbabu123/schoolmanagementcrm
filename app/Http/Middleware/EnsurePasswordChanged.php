<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// A password chosen by an admin (or the CSV import default) is known to
// someone else. Until the user sets their own, every page except the
// "set your password" screen and logout sends them there.
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('password.force', 'password.force.update', 'logout')
        ) {
            return $request->expectsJson()
                ? response()->json(['message' => 'You must set a new password first.'], 403)
                : redirect()->route('password.force');
        }

        return $next($request);
    }
}
