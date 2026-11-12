<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsReady
{
    // Backstops AuthController::login()'s redirect: without this, an
    // unverified/pending user could bypass the holding page just by typing
    // a dashboard URL directly while still logged in.
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && ! $user->isSuperAdmin()
            && (! $user->hasVerifiedEmail() || ($user->institute && ! $user->institute->isActive()))
        ) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
