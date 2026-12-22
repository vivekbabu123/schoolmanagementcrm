<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Blocks a page whose module the user's institute doesn't have - left out
// of its plan, or switched off platform-wide by the SuperAdmin.
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        Modules::flushCache(); // fresh platform switches for every request

        $user   = $request->user();
        $module = Modules::forRoute($request->route()?->getName());

        if ($module && $user && ! Modules::allowedFor($user, $module)) {
            $label   = Modules::label($module);
            $message = $user->isAdmin()
                ? "{$label} is not included in your plan. Upgrade your plan to use it."
                : "{$label} is not available for your institute.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect($user->dashboardRoute())->with('module_locked', $message);
        }

        return $next($request);
    }
}
