<?php
namespace App\Http\Controllers\Teacher;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ServesPrivateFile;
use App\Models\UserDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    use ServesPrivateFile;

    public function index()
    {
        $user = Auth::user();
        $docs = UserDocument::where('user_id',$user->id)->latest()->get();
        return view('teacher.documents.index', compact('user','docs'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'title'         => ['required','string','max:255'],
            'document_type' => ['required','in:degree,certificate,experience_letter,marksheet,id_proof,other'],
            'description'   => ['nullable','string','max:500'],
            'file'          => ['required','file','max:8192','mimes:pdf,jpg,jpeg,png,doc,docx'],
        ]);
        $file = $request->file('file');
        $path = $file->store('documents/'.$user->id, 'private');

        UserDocument::create([
            'institute_id'  => $user->institute_id,
            'user_id'       => $user->id,
            'title'         => $data['title'],
            'document_type' => $data['document_type'],
            'description'   => $data['description'] ?? null,
            'file_path'     => $path,
            'file_name'     => $file->getClientOriginalName(),
            'file_size'     => $file->getSize(),
        ]);
        return redirect()->route('teacher.documents.index')->with('success','Document uploaded successfully.');
    }

    public function view(UserDocument $document)
    {
        abort_if($document->user_id !== Auth::id(), 403);
        return $this->servePrivateFile($document->file_path, $document->file_name);
    }

    public function destroy(UserDocument $document)
    {
        abort_if($document->user_id !== Auth::id(), 403);
        Storage::disk('private')->delete($document->file_path);
        $document->delete();
        return redirect()->route('teacher.documents.index')->with('success','Document deleted.');
    }
}
