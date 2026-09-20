<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNoticeRequest;
use App\Models\Notice;
use Illuminate\Support\Facades\Auth;

class NoticeController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $institute = $this->institute();
        $notices = Notice::where('institute_id', $institute->id)
            ->with('creator')
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(20);

        return view('admin.notices.index', compact('notices','institute'));
    }

    public function store(StoreNoticeRequest $request)
    {
        $institute = $this->institute();
        $data = $request->validated();

        Notice::create([
            'institute_id' => $institute->id,
            'created_by'   => Auth::id(),
            'title'        => $data['title'],
            'content'      => $data['content'],
            'type'         => $data['type'],
            'target_roles' => !empty($data['target_roles']) ? $data['target_roles'] : null,
            'is_pinned'    => $request->boolean('is_pinned'),
            'is_published' => $request->boolean('is_published', true),
            'expires_at'   => $data['expires_at'] ?? null,
        ]);

        return redirect()->route('admin.notices.index')->with('success', 'Notice published successfully.');
    }

    public function destroy(Notice $notice)
    {
        abort_if($notice->institute_id !== $this->institute()->id, 403);
        $notice->delete();
        return back()->with('success', 'Notice deleted.');
    }

    public function togglePin(Notice $notice)
    {
        abort_if($notice->institute_id !== $this->institute()->id, 403);
        $notice->update(['is_pinned' => !$notice->is_pinned]);
        return back()->with('success', $notice->is_pinned ? 'Notice pinned.' : 'Notice unpinned.');
    }
}