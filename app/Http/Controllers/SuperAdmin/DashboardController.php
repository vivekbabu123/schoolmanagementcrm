<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_institutes' => Institute::count(),
            'total_admins'     => User::where('role', Role::Admin->value)->count(),
            'total_teachers'   => User::where('role', Role::Teacher->value)->count(),
            'total_students'   => User::where('role', Role::Student->value)->count(),
        ];

        $recent_institutes = Institute::withCount(['admins', 'teachers', 'students'])
            ->latest()
            ->take(5)
            ->get();

        return view('superadmin.dashboard', compact('stats', 'recent_institutes'));
    }
}
