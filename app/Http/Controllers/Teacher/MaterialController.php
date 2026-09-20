<?php
namespace App\Http\Controllers\Teacher;
use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\StudyMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $institute = $this->institute();
        $materials = StudyMaterial::where('institute_id', $institute->id)
            ->where('uploaded_by', Auth::id())
            ->with('eduClass')->latest()->get();
        $classes = EduClass::where('institute_id', $institute->id)->orderBy('order')->get();
        return view('teacher.materials.index', compact('materials','classes','institute'));
    }

    public function store(Request $request)
    {
        $institute = $this->institute();
        $data = $request->validate([
            'title'          => ['required','string','max:255'],
            'subject'        => ['nullable','string','max:100'],
            'edu_class_id'   => ['nullable','exists:edu_classes,id'],
            'description'    => ['nullable','string'],
            'file'           => ['required','file','max:10240','mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png'],
            'allow_download' => ['nullable','boolean'],
        ]);

        $file     = $request->file('file');
        $ext      = strtolower($file->getClientOriginalExtension());
        $fileType = match(true) {
            in_array($ext,['jpg','jpeg','png','gif']) => 'image',
            $ext === 'pdf'                            => 'pdf',
            in_array($ext,['doc','docx'])             => 'doc',
            in_array($ext,['ppt','pptx'])             => 'ppt',
            default                                   => 'other',
        };

        $path = $file->store('materials', 'private');

        StudyMaterial::create([
            'institute_id'   => $institute->id,
            'edu_class_id'   => $data['edu_class_id'] ?? null,
            'uploaded_by'    => Auth::id(),
            'title'          => $data['title'],
            'subject'        => $data['subject'] ?? null,
            'description'    => $data['description'] ?? null,
            'file_path'      => $path,
            'file_name'      => $file->getClientOriginalName(),
            'file_size'      => $file->getSize(),
            'file_type'      => $fileType,
            'is_published'   => true,
            'allow_download' => $request->boolean('allow_download'),
            'published_at'   => now(),
        ]);

        return redirect()->route('teacher.materials.index')->with('success', 'Study material uploaded successfully.');
    }

    public function destroy(StudyMaterial $material)
    {
        abort_if($material->uploaded_by !== Auth::id(), 403);
        Storage::disk('private')->delete($material->file_path);
        $material->delete();
        return redirect()->route('teacher.materials.index')->with('success', 'Material deleted.');
    }
}
