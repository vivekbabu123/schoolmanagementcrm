<?php
namespace App\Http\Controllers\Student;
use App\Http\Controllers\Controller;
use App\Models\StudyMaterial;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    public function index()
    {
        $student   = Auth::user();
        $institute = $student->institute;
        $materials = StudyMaterial::where('institute_id', $institute->id)
            ->where('is_published', true)
            ->where(fn($q) => $q->whereNull('edu_class_id')
                               ->orWhere('edu_class_id', $student->edu_class_id))
            ->with(['eduClass','uploader'])
            ->latest()->get();
        return view('student.materials.index', compact('materials','institute','student'));
    }

    public function view(StudyMaterial $material)
    {
        $student = Auth::user();
        abort_if($material->institute_id !== $student->institute_id, 403);
        abort_if(!$material->is_published, 403);

        $path = Storage::disk('private')->path($material->file_path);
        abort_if(!file_exists($path), 404);

        // Students always get inline (view only, no download)
        return response()->file($path, [
            'Content-Type'        => mime_content_type($path),
            'Content-Disposition' => 'inline; filename="' . $material->file_name . '"',
            'X-Frame-Options'     => 'SAMEORIGIN',
        ]);
    }
}