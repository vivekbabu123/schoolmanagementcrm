<?php
namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\VideoLecture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    private function teacher() { return Auth::user(); }

    public function index()
    {
        $teacher  = $this->teacher();
        $institute = $teacher->institute;
        $classes   = $institute->classes()->with('sections')->get();
        $videos    = VideoLecture::where('uploaded_by', $teacher->id)
                                 ->with(['eduClass','section'])
                                 ->latest()->get();
        return view('teacher.videos.index', compact('institute','classes','videos'));
    }

    public function store(Request $request)
    {
        $teacher = $this->teacher();
        $data = $request->validate([
            'title'            => ['required','string','max:200'],
            'edu_class_id'     => ['nullable','exists:edu_classes,id'],
            'section_id'       => ['nullable','exists:sections,id'],
            'video_type'       => ['required','in:youtube,link'],
            'video_url'        => ['required','url','max:500'],
            'subject'          => ['nullable','string','max:80'],
            'description'      => ['nullable','string','max:1000'],
            'duration_minutes' => ['nullable','integer','min:1','max:600'],
            'is_published'     => ['nullable','boolean'],
        ]);

        $data['institute_id'] = $teacher->institute->id;
        $data['uploaded_by']  = $teacher->id;
        $data['is_published'] = $request->boolean('is_published');
        if ($data['is_published']) $data['published_at'] = now();

        VideoLecture::create($data);
        return back()->with('success', 'Video lecture added successfully.');
    }

    public function destroy(VideoLecture $video)
    {
        abort_if($video->uploaded_by !== $this->teacher()->id, 403);
        $video->delete();
        return back()->with('success', 'Video deleted.');
    }

    public function togglePublish(VideoLecture $video)
    {
        abort_if($video->uploaded_by !== $this->teacher()->id, 403);
        $video->update([
            'is_published' => !$video->is_published,
            'published_at' => $video->is_published ? null : now(),
        ]);
        return back()->with('success', $video->is_published ? 'Video unpublished.' : 'Video published.');
    }
}
