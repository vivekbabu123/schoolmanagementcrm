<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\UserDevice;
use App\Support\DeviceSessions;
use Illuminate\Http\Request;

// Live sessions: every device logged in right now, across all institutes.
class SessionController extends Controller
{
    public function index(Request $request)
    {
        $institute = $request->filled('institute') ? Institute::find($request->integer('institute')) : null;

        $devices = UserDevice::live()
            ->with('user.institute')
            ->whereHas('user', fn ($q) => $institute ? $q->where('institute_id', $institute->id) : $q)
            ->orderByDesc('last_seen_at')
            ->paginate(25)
            ->withQueryString();

        return view('superadmin.sessions.index', compact('devices', 'institute'));
    }

    public function destroy(UserDevice $device)
    {
        $name = $device->user?->name ?? 'User';
        $label = $device->label();

        DeviceSessions::signOut($device);

        return back()->with('success', "{$name} was logged out of {$label}.");
    }
}
