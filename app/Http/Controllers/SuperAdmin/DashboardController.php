<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_institutes'   => Institute::count(),
            'active_institutes'  => Institute::where('status', Status::Active->value)->count(),
            'blocked_institutes' => Institute::where('status', Status::Inactive->value)->count(),
            'pending_institutes' => Institute::where('status', Status::Pending->value)->count(),
            'total_admins'       => User::where('role', Role::Admin->value)->count(),
            'total_teachers'     => User::where('role', Role::Teacher->value)->count(),
            'total_students'     => User::where('role', Role::Student->value)->count(),
            'total_employees'    => User::where('role', Role::Employee->value)->count(),
            'total_guardians'    => User::where('role', Role::Guardian->value)->count(),
        ];

        $typeCounts = [
            'school'     => Institute::where('type', 'school')->count(),
            'college'    => Institute::where('type', 'college')->count(),
            'coaching'   => Institute::where('type', 'coaching')->count(),
            'university' => Institute::where('type', 'university')->count(),
        ];

        $months = collect(range(5, 0))->map(fn ($i) => Carbon::now()->subMonths($i));
        $growthLabels = $months->map(fn ($m) => $m->format('M'))->all();
        $growthCounts = $months->map(function ($month) {
            return Institute::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();
        })->all();

        $recent_institutes = Institute::withCount(['admins', 'teachers', 'students'])
            ->latest()
            ->take(5)
            ->get();

        return view('superadmin.dashboard', compact(
            'stats', 'typeCounts', 'growthLabels', 'growthCounts', 'recent_institutes'
        ));
    }
}
