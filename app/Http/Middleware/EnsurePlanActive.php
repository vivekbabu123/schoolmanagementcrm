<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Once an institute's plan has expired, all of its users (admin, staff,
// students, parents) only see the "plan expired" page until the
// SuperAdmin renews it. Nothing is deleted. The SuperAdmin is never locked.
class EnsurePlanActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isSuperAdmin() && $user->institute?->planExpired()
            && ! $request->routeIs('plan.expired', 'logout')
        ) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Your institute\'s plan has expired.'], 403)
                : redirect()->route('plan.expired');
        }

        return $next($request);
    }
}
