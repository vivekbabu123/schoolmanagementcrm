<?php
namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use Illuminate\Support\Facades\Auth;

class NoticeController extends Controller
{
    public function index()
    {
        $user      = Auth::user();
        $institute = $user->institute;

        $notices = Notice::where('institute_id', $institute->id)
            ->where('is_published', true)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->where(fn($q) => $q->whereNull('target_roles')
                ->orWhereJsonContains('target_roles', 'teacher'))
            ->with('creator')
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(20);

        return view('teacher.notices.index', compact('notices','institute','user'));
    }
}
