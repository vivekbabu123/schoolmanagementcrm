<?php
namespace App\Http\Controllers\Employee;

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
        $user      = Auth::user();
        $institute = $user->institute;

        $documents = UserDocument::where('user_id', $user->id)
            ->latest()->paginate(15);

        return view('employee.documents.index', compact('documents','institute','user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'title'         => ['required','string','max:255'],
            'document_type' => ['required','in:id_proof,certificate,experience_letter,other'],
            'file'          => ['required','file','mimes:pdf,jpg,jpeg,png','max:5120'],
        ]);

        $path = $request->file('file')->store("documents/{$user->institute_id}", 'private');

        UserDocument::create([
            'user_id'       => $user->id,
            'institute_id'  => $user->institute_id,
            'title'         => $request->title,
            'document_type' => $request->document_type,
            'file_path'     => $path,
            'file_name'     => $request->file('file')->getClientOriginalName(),
            'file_size'     => $request->file('file')->getSize(),
        ]);

        return back()->with('success', 'Document uploaded successfully.');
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
        return back()->with('success', 'Document deleted.');
    }
}
