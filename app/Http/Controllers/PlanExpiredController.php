<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

// The only page an institute's users can reach once its plan has expired
// (see EnsurePlanActive).
class PlanExpiredController extends Controller
{
    public function __invoke()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        if (! $institute?->planExpired()) {
            return redirect($user->dashboardRoute());
        }

        return view('auth.plan-expired', [
            'user'      => $user,
            'institute' => $institute,
            'support'   => [
                'phone' => config('app.support_phone'),
                'email' => config('app.support_email'),
            ],
        ]);
    }
}
