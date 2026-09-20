<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\VideoLecture;
use Illuminate\Support\Facades\Auth;

class VideoController extends Controller
{
    public function index()
    {
        $student   = Auth::user();
        $institute = $student->institute;
        $videos    = VideoLecture::where('institute_id', $institute->id)
                                 ->where('is_published', true)
                                 ->where(function($q) use ($student) {
                                     $q->whereNull('edu_class_id')
                                       ->orWhere('edu_class_id', $student->edu_class_id);
                                 })
                                 ->with(['eduClass','uploadedBy'])
                                 ->latest('published_at')->get();
        return view('student.videos.index', compact('institute','videos','student'));
    }
}
